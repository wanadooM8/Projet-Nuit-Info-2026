<?php

namespace Tests\Feature\Terminal;

use App\Console\Commands\TerminalRenderCommand;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Invariants de tous les écrans curl, en couleurs, en 16 couleurs et sans couleurs (TRM-15) : ce que
 * le jury lit dans sa copie enregistrée, où seules les séquences SGR sont rendues.
 */
class AllScreensInvariantsTest extends TestCase
{
    use InteractsWithTerminal;

    /** Éco-conception : un écran pèse au plus 12 Ko. */
    private const MAX_BYTES = 12 * 1024;

    /**
     * Plafond de lignes par famille d'écran : l'existant au 4 décembre 06:50 (accueil 38, aide 40,
     * plan 68, salle 56, Kairo 29, voyage 88, 404 9) plus la place des ajouts prévus par la refonte.
     *
     * @var array<string, int>
     */
    private const MAX_LINES = [
        'home' => 60,
        'help' => 60,
        'map' => 100,
        'room' => 80,
        'mascot' => 50,
        'travel' => 130,
        'error' => 40,
    ];

    /**
     * Séquences d'effacement encore envoyées par le voyage animé : TRM-20 les remplace par des lignes qui
     * apparaissent une à une. Après TRM-20, cette exception ne retire plus rien.
     *
     * @var list<string>
     */
    private const LEGACY_TRAVEL_CLEARING = ["\e[2J", "\e[H"];

    /**
     * @return array<string, array{string, string}>
     */
    public static function screens(): array
    {
        $cases = [];

        foreach (TerminalRenderCommand::allScreens() as $path) {
            foreach (['couleurs' => '', '16 couleurs' => 'couleurs=16', 'sans couleurs' => 'nocolor'] as $label => $query) {
                $cases["{$path} {$label}"] = [$path, $query];
            }
        }

        return $cases;
    }

    #[DataProvider('screens')]
    public function test_screen_keeps_the_terminal_invariants(string $path, string $query): void
    {
        $uri = $query === '' ? $path : $path.(str_contains($path, '?') ? '&' : '?').$query;
        $response = $this->getTerminal($uri);
        $content = $response->baseResponse instanceof StreamedResponse
            ? (string) $response->streamedContent()
            : (string) $response->getContent();

        if (str_starts_with($path, '/voyage/')) {
            $content = str_replace(self::LEGACY_TRAVEL_CLEARING, '', $content);
        }

        $this->assertSame($path === TerminalRenderCommand::NOT_FOUND_PATH ? 404 : 200, $response->getStatusCode());

        $this->assertTerminalScreen(TestResponse::fromBaseResponse(new Response($content, $response->getStatusCode(), [
            'Content-Type' => (string) $response->headers->get('Content-Type'),
        ])));

        $this->assertSame(0, preg_match_all('/\e(?!\[[0-9;]*m)/', $content), 'Séquence non SGR (effacement, curseur, OSC…).');
        $this->assertSame(0, preg_match('/[\x00-\x08\x0b-\x1a\x1c-\x1f\x7f]/', $content), 'Caractère de contrôle autre que le saut de ligne.');

        if ($query === 'nocolor') {
            $this->assertStringNotContainsString("\e", $content, 'Séquence ESC malgré ?nocolor.');
        }

        $this->assertLessThanOrEqual(self::MAX_BYTES, strlen($content), 'Écran de plus de 12 Ko.');

        $family = self::family($path);
        $this->assertLessThanOrEqual(self::MAX_LINES[$family], substr_count($content, "\n"), "Écran plus long que le plafond « {$family} ».");
    }

    private static function family(string $path): string
    {
        return match (true) {
            $path === TerminalRenderCommand::NOT_FOUND_PATH => 'error',
            $path === '/' => 'home',
            $path === '/aide' => 'help',
            $path === '/plan' => 'map',
            str_starts_with($path, '/annee/') => 'room',
            str_starts_with($path, '/mascotte') => 'mascot',
            default => 'travel',
        };
    }
}
