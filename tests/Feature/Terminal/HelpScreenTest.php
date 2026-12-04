<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Canvas;
use App\Terminal\Commands;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * `/aide` en terminal (TRM-17) : chaque commande, les options d'affichage, le raccourci shell et
 * l'astuce Windows, avec les composants de l'accueil.
 */
class HelpScreenTest extends TestCase
{
    use InteractsWithTerminal;

    private const PUBLIC_ROOT = 'https://projet-nuit-info.alwaysdata.net';

    public function test_help_explains_every_command_with_its_curl_line(): void
    {
        $response = $this->assertTerminalScreen($this->getTerminal('/aide?nocolor'))->assertOk();
        $content = (string) $response->getContent();

        foreach (Commands::available() as $command) {
            $this->assertStringContainsString($command['summary'], $content);
            $this->assertStringContainsString(Commands::curl($command), $content);
        }

        $this->assertStringContainsString('AIDE · LE MUSÉE DES RÉUSSITES EN TERMINAL', $content);
    }

    public function test_help_lists_the_display_options_the_shortcut_and_the_windows_tip(): void
    {
        $content = (string) $this->getTerminal('/aide?nocolor')->getContent();

        foreach (['?nocolor', '?couleurs=16', '?format=html', '?format=txt'] as $option) {
            $this->assertStringContainsString($option, $content);
        }

        $this->assertStringContainsString('musee() { curl -sL "'.Commands::baseUrl().'/$1"; }', $content);
        $this->assertStringContainsString('musee 2012', $content);
        $this->assertStringContainsString('curl.exe', $content);
    }

    public function test_help_never_cuts_a_command_with_the_public_url(): void
    {
        config(['app.url' => self::PUBLIC_ROOT]);

        $content = (string) $this->assertTerminalScreen($this->getTerminal('/aide?nocolor'))->getContent();

        foreach (explode("\n", $content) as $line) {
            if (str_contains($line, 'curl ')) {
                $this->assertStringEndsNotWith('…', $line, "Commande rognée : « {$line} »");
            }
        }

        $this->assertStringContainsString('curl -sL -d "" '.self::PUBLIC_ROOT.'/annee/2026/vote', $content);
        $this->assertStringContainsString('musee() { curl -sL "'.self::PUBLIC_ROOT.'/$1"; }', $content);
    }

    public function test_help_in_colors_only_uses_sgr_and_dims_what_repeats(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/aide'))->getContent();

        $this->assertStringContainsString("\e[", $content);
        $this->assertStringContainsString("\e[1m/plan\e[0m", $content);
        $this->assertStringContainsString('Options d\'affichage', Canvas::stripAnsi($content));
    }
}
