<?php

namespace Tests\Feature;

use App\Terminal\Canvas;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Tests de fumée de toutes les routes GET publiques : navigateur (Inertia / redirection) et terminal (curl).
 * Liste centrale : ajouter une ligne ici suffit à couvrir une nouvelle route (OPS-05).
 */
class SmokeTest extends TestCase
{
    use InteractsWithTerminal;

    /**
     * @return array<string, array{uri: string, component: string|null, redirect: string|null, streamed: bool}>
     */
    public static function publicRoutes(): array
    {
        return [
            'home' => [
                'uri' => '/',
                'component' => 'museum/corridor',
                'redirect' => null,
                'streamed' => false,
            ],
            'help' => [
                'uri' => '/aide',
                'component' => 'help',
                'redirect' => null,
                'streamed' => false,
            ],
            'museum.year (2006)' => [
                'uri' => '/annee/2006',
                'component' => 'museum/corridor',
                'redirect' => null,
                'streamed' => false,
            ],
            'museum.year (2026)' => [
                'uri' => '/annee/2026',
                'component' => 'museum/corridor',
                'redirect' => null,
                'streamed' => false,
            ],
            'museum.year (2046)' => [
                'uri' => '/annee/2046',
                'component' => 'museum/corridor',
                'redirect' => null,
                'streamed' => false,
            ],
            'museum.map' => [
                'uri' => '/plan',
                'component' => 'museum/map',
                'redirect' => null,
                'streamed' => false,
            ],
            'shop.index' => [
                'uri' => '/boutique',
                'component' => 'shop/index',
                'redirect' => null,
                'streamed' => false,
            ],
            'shop.show' => [
                'uri' => '/boutique/chaussettes-rs-100-lot-de-3',
                'component' => 'shop/show',
                'redirect' => null,
                'streamed' => false,
            ],
            'mascot' => [
                'uri' => '/mascotte',
                'component' => null,
                'redirect' => '/',
                'streamed' => false,
            ],
            'travel' => [
                'uri' => '/voyage/2030',
                'component' => null,
                'redirect' => '/annee/2030',
                'streamed' => true,
            ],
        ];
    }

    #[DataProvider('publicRoutes')]
    public function test_public_routes_render_for_browsers(string $uri, ?string $component, ?string $redirect, bool $streamed): void
    {
        $response = $this->get($uri, [
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0',
        ]);

        if ($redirect !== null) {
            $response->assertRedirect($redirect);

            return;
        }

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component((string) $component));
    }

    #[DataProvider('publicRoutes')]
    public function test_public_routes_render_for_terminal_clients(string $uri, ?string $component, ?string $redirect, bool $streamed): void
    {
        $response = $this->getTerminal($uri);

        if (! $streamed) {
            $this->assertTerminalScreen($response)->assertOk();

            return;
        }

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $content = $response->streamedContent();
        $this->assertNotSame('', trim(Canvas::stripAnsi($content)));
        $this->assertStringNotContainsString('<', $content);

        foreach (explode("\n", $content) as $number => $line) {
            $clean = str_replace("\e[2J\e[H", '', $line);
            $this->assertLessThanOrEqual(
                Canvas::WIDTH,
                Canvas::width($clean),
                sprintf('La ligne %d dépasse %d colonnes : « %s »', $number + 1, Canvas::WIDTH, Canvas::stripAnsi($clean)),
            );
        }
    }
}
