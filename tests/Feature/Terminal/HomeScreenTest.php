<?php

namespace Tests\Feature\Terminal;

use App\Terminal\Commands;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Accueil curl et /aide (TRM-02, palier éliminatoire du défi « curl-moi ça »).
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

        $this->assertStringNotContainsString('/boutique', $content, 'La boutique n\'a pas encore d\'écran terminal.');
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
}
