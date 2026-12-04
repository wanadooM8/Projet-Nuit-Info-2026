<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class PanacheTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_travel_streams_animation_then_the_room_screen(): void
    {
        $response = $this->getTerminal('/voyage/2030?nocolor');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('VOYAGE TEMPOREL', $content);
        $this->assertStringContainsString('2026 → 2030', $content);
        $this->assertStringContainsString('2030 ·', $content);
        $this->assertStringNotContainsString('<', $content);
        $this->assertMaxWidth($content);
    }

    public function test_travel_to_2046_triggers_takeover_and_glitch(): void
    {
        $response = $this->getTerminal('/voyage/2046?nocolor');
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('PRISE DE CONTRÔLE DU TERMINAL', $content);
        $this->assertStringContainsString('2046', $content);
        $this->assertMaxWidth($content);
    }

    public function test_text_glitch_only_corrupts_high_malice_and_preserves_ansi(): void
    {
        $sample = "\e[31mBonjour le musée\e[0m";

        $this->assertSame($sample, TextGlitch::corrupt($sample, 3, 2035));

        $corrupted = TextGlitch::corrupt($sample, 5, 2046);
        $this->assertNotSame($sample, $corrupted);
        $this->assertStringStartsWith("\e[31m", $corrupted);
        $this->assertStringEndsWith("\e[0m", $corrupted);
    }

    public function test_mascot_screen_adapts_ascii_mood_to_year(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2006&nocolor'))
            ->assertOk()
            ->assertSee('KAIRO · serviable')
            ->assertSee('^ _ ^')
            ->assertSee('malice 0/5');

        $this->assertTerminalScreen($this->getTerminal('/mascotte?annee=2046&nocolor'))
            ->assertOk()
            ->assertSee('PRISE DE CONTRÔLE')
            ->assertSee('! _ !')
            ->assertSee('malice 5/5');
    }

    public function test_browsers_still_get_redirects_for_travel_and_mascot(): void
    {
        $this->get('/voyage/2030')->assertRedirect('/annee/2030');
        $this->get('/mascotte')->assertRedirect('/');
    }

    private function assertMaxWidth(string $content): void
    {
        foreach (explode("\n", $content) as $number => $line) {
            $clean = str_replace("\e[2J\e[H", '', $line);
            $this->assertLessThanOrEqual(
                Canvas::WIDTH,
                Canvas::width($clean),
                sprintf('Ligne %d > %d colonnes : %s', $number + 1, Canvas::WIDTH, Canvas::stripAnsi($clean)),
            );
        }
    }
}
