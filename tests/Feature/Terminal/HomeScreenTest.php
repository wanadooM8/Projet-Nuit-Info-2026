<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Commands;
use App\Terminal\Theme;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Accueil curl et /aide (TRM-02, refait par TRM-17 : palier éliminatoire du défi « curl-moi ça »).
 */
class HomeScreenTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_curl_home_shows_name_purpose_and_commands(): void
    {
        $response = $this->assertTerminalScreen($this->getTerminal('/'))->assertOk();
        $content = (string) $response->getContent();

        $response->assertSee('Le Musée des Réussites')
            ->assertSee('Kairo')
            ->assertSee('41 salles');
        $this->assertGreaterThanOrEqual(count(Commands::available()), substr_count($content, 'curl -sL '));
    }

    public function test_home_lists_exactly_the_available_commands(): void
    {
        $content = (string) $this->getTerminal('/?nocolor')->getContent();

        foreach (Commands::available() as $command) {
            $this->assertStringContainsString(Commands::curl($command), $content);
        }

        $this->assertStringContainsString('/boutique', $content, 'La boutique a son écran terminal (TRM-07) : elle est sur l\'accueil.');
    }

    public function test_help_explains_every_available_command(): void
    {
        $response = $this->assertTerminalScreen($this->getTerminal('/aide'))->assertOk();

        foreach (Commands::available() as $command) {
            $response->assertSee($command['summary'], false);
        }

        $response->assertSee('?nocolor');
    }

    public function test_browser_still_gets_the_html_home(): void
    {
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 Firefox/133.0'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_home_and_help_are_always_available(): void
    {
        $routes = array_column(Commands::available(), 'route');

        $this->assertContains('home', $routes);
        $this->assertContains('help', $routes);
    }

    public function test_home_fits_in_a_terminal_with_logo_prompt_purpose_and_kairo(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/?nocolor'))->getContent();
        $lines = explode("\n", rtrim($content, "\n"));

        $this->assertLessThanOrEqual(40, count($lines), 'L\'accueil doit tenir dans un terminal de 40 lignes.');
        $this->assertStringContainsString('Le Musée des Réussites · 2006 → 2046', $lines[0]);
        $this->assertStringContainsString('▒▒ ▒▒ ██ ▒▒  tu es en 2026', $lines[0]);
        $this->assertStringContainsString('> n\'importe quoi▌', $content);
        $this->assertStringContainsString('░▒▓ ERREUR TEMPORELLE ▓▒░ projeté en 2026', $content);
        $this->assertStringContainsString('█▄▄ █▄▄   █   █ █▄█ ▄▄█ █▄▄ █▄▄', $content, 'Logo maison « LE MUSÉE ».');
        $this->assertStringContainsString('Kairo · malicieuse', $content);

        $purpose = array_values(array_filter($lines, fn (string $line): bool => str_contains($line, 'IA obscure')));
        $this->assertCount(1, $purpose);
        $start = array_search($purpose[0], $lines, true);
        $this->assertSame('', trim($lines[$start + 3]), 'Le propos tient en exactement 3 lignes.');
        $this->assertStringContainsString('41 salles', $lines[$start + 1]);
        $this->assertStringContainsString('Kairo', $lines[$start + 2]);
    }

    public function test_home_commands_use_short_labels_and_post_with_an_empty_body(): void
    {
        config(['app.url' => 'https://projet-nuit-info.alwaysdata.net']);
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/?nocolor'))->getContent();

        $this->assertStringNotContainsString('-X POST', $content);
        $this->assertStringContainsString('curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote', $content);
        $this->assertMatchesRegularExpression('~^   Une salle +curl -sL https://projet-nuit-info\.alwaysdata\.net/2026$~m', $content);

        foreach (explode("\n", $content) as $line) {
            $this->assertStringEndsNotWith('…', $line, "Ligne rognée : « {$line} »");
        }

        foreach (Commands::available() as $command) {
            $this->assertLessThanOrEqual(14, mb_strwidth($command['label']), $command['label']);
        }
    }

    public function test_home_shows_the_visitor_prompt_without_control_characters_or_tags(): void
    {
        $content = (string) $this->assertTerminalScreen(
            $this->getTerminal('/?nocolor&prompt='.rawurlencode("bonjour <b>Kairo</b>\e[2J"))
        )->getContent();

        $this->assertStringContainsString('> bonjour bKairo/b[2J▌', $content);
        $this->assertStringNotContainsString("\e", $content);

        $long = (string) $this->getTerminal('/?nocolor&prompt='.str_repeat('a', 200))->getContent();
        $this->assertStringContainsString('> '.str_repeat('a', 59).'…▌', $long);
    }

    public function test_home_in_colors_paints_the_four_era_pastilles(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/'))->getContent();
        $band = explode("\n", $content)[0];

        foreach ([1, 2, 3, 4] as $era) {
            $this->assertStringContainsString(Theme::sgr("era{$era}"), $band);
        }
    }
}
