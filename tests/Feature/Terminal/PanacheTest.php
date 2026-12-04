<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class PanacheTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_travel_streams_a_tunnel_of_lines_then_the_room_screen(): void
    {
        $response = $this->getTerminal('/voyage/2030?nocolor');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('VOYAGE TEMPOREL · 2026 → 2030', $content);
        $this->assertMatchesRegularExpression('/░▒▓█ +2027 +█▓▒░/u', $content, 'Une ligne du tunnel par année traversée.');
        $this->assertMatchesRegularExpression('/░▒▓█ +2030 +█▓▒░/u', $content);
        $this->assertStringContainsString('2030 ·', $content, 'La salle suit le voyage.');
        $this->assertStringNotContainsString("\e", $content, 'Aucune séquence ESC avec ?nocolor.');
        $this->assertStreamedScreen($content);
    }

    public function test_travel_never_clears_the_screen_and_samples_long_trips(): void
    {
        $content = $this->getTerminal('/voyage/2006')->streamedContent();

        $this->assertStringContainsString("\e[", $content, 'Le voyage est en couleurs par défaut.');
        $this->assertStreamedScreen($content);

        preg_match_all('/^ *\S*░\S* +(\d{4}) +\S*░\S*$/mu', Canvas::stripAnsi($content), $matches);
        $this->assertCount(15, $matches[1], '20 années d\'écart : 15 lignes de tunnel au plus.');
        $this->assertSame('2006', end($matches[1]), 'Le tunnel finit sur l\'année d\'arrivée.');
    }

    public function test_travel_to_2046_triggers_takeover_without_breaking_the_room_text(): void
    {
        $response = $this->getTerminal('/voyage/2046?nocolor');
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('KAIRO A PRIS LE TERMINAL', $content);
        $this->assertStringContainsString('×_×', $content);
        $this->assertStringContainsString('Le Pacte de 2046', $content, 'Le texte de la salle reste intact.');
        $this->assertStringContainsString('L\'Humanité reprend la main', $content);
        $this->assertStreamedScreen($content);
    }

    public function test_glitch_breaks_the_decor_never_the_letters(): void
    {
        $sample = "\e[31m┌──────────┐ Bonjour le musée │█▓▒░│\e[0m";

        $this->assertSame($sample, TextGlitch::corrupt($sample, 3, 2035));

        $corrupted = TextGlitch::corrupt($sample, 5, 2046);
        $this->assertNotSame($sample, $corrupted);
        $this->assertStringContainsString('Bonjour le musée', $corrupted);
        $this->assertStringStartsWith("\e[31m", $corrupted);
        $this->assertStringEndsWith("\e[0m", $corrupted);
        $this->assertSame(Canvas::width($sample), Canvas::width($corrupted));
        $this->assertSame($corrupted, TextGlitch::corrupt($sample, 5, 2046), 'Même graine, même sortie.');
    }

    public function test_mascot_screen_adapts_kairo_to_the_year_and_shows_his_evolution(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2006&nocolor'))
            ->assertOk()
            ->assertSee('Kairo · serviable')
            ->assertSee('^_^')
            ->assertSee('malice 0/5')
            ->assertSee('[2006 ^_^]── 2016 ^_~ ── 2026 ¬_¬ ── 2036 ò_ó ── 2042 Ò_Ó ── 2046 ×_×')
            ->assertSee('/voyage/2006');

        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2046&nocolor'))
            ->assertOk()
            ->assertSee('KAIRO A PRIS LE TERMINAL')
            ->assertSee('Kairo · PRISE DE CONTRÔLE')
            ->assertSee('×_×')
            ->assertSee('malice 5/5')
            ->assertSee('[2046 ×_×]');

        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2030'))->assertOk();
        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2042&couleurs=16'))->assertOk()
            ->assertSee('Kairo · menaçante');
    }

    public function test_browsers_still_get_redirects_for_travel_and_mascot(): void
    {
        $this->get('/voyage/2030')->assertRedirect('/annee/2030');
        $this->get('/mascotte')->assertRedirect('/');
    }

    /**
     * Mêmes règles qu'`assertTerminalScreen()` pour une sortie streamée : SGR seulement, ≤ 80 colonnes,
     * glyphes sûrs, aucune balise.
     */
    private function assertStreamedScreen(string $content): void
    {
        $withoutSgr = (string) preg_replace('/\e\[[0-9;]*m/', '', $content);

        $this->assertStringNotContainsString("\e", $withoutSgr, 'Seulement des séquences SGR (ni effacement ni curseur).');
        $this->assertStringNotContainsString('<', $content);
        $this->assertDoesNotMatchRegularExpression('/[^'.Canvas::SAFE_CHARACTERS.']/u', $withoutSgr);
        $this->assertSame([], Canvas::unknownGlyphs());

        foreach (explode("\n", $content) as $number => $line) {
            $this->assertLessThanOrEqual(
                Canvas::WIDTH,
                Canvas::width($line),
                sprintf('Ligne %d > %d colonnes : %s', $number + 1, Canvas::WIDTH, Canvas::stripAnsi($line)),
            );
        }
    }
}
