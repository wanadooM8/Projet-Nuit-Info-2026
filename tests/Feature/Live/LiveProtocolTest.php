<?php

namespace Tests\Feature\Live;

use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use App\Terminal\Live\KeyMap;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Protocole live : images à la taille du terminal, en-têtes X-Musee-*, 204, erreurs (TRM-23).
 */
class LiveProtocolTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_help_is_a_full_screen_image_with_its_keys(): void
    {
        $response = $this->live('/live/aide', 100, 30);

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertHeader('X-Musee-Keys', 'm=GET:/live/plan ?=GET:/live/aide q=QUIT')
            ->assertHeader('X-Musee-Refresh', '10');

        $this->assertImage((string) $response->getContent(), 100, 30);
        $this->assertKeyBarMatchesHeader($response);
        $this->assertStringContainsString('Ctrl+C', Canvas::stripAnsi((string) $response->getContent()));
    }

    public function test_live_home_shows_the_help_until_the_animated_home_exists(): void
    {
        $response = $this->live('/live', 80, 24);

        $response->assertOk()->assertHeader('X-Musee-Keys', 'm=GET:/live/plan ?=GET:/live/aide q=QUIT');
        $this->assertImage((string) $response->getContent(), 80, 24);
    }

    public function test_the_size_defaults_to_80_by_24_and_is_bounded(): void
    {
        $this->assertImage((string) $this->getTerminal('/live/aide')->getContent(), 80, 24);
        $this->assertImage((string) $this->live('/live/aide', 300, 200)->getContent(), Frame::MAX_COLS, Frame::MAX_LINES);
    }

    public function test_a_small_terminal_is_asked_to_grow_without_overflowing(): void
    {
        $response = $this->live('/live/aide', 60, 20);
        $content = (string) $response->getContent();

        $response->assertOk()->assertHeader('X-Musee-Keys', 'r=RETRY q=QUIT');

        $this->assertStringStartsWith(Frame::CLEAR, $content);
        $this->assertStringContainsString('Agrandis ta fenêtre (actuellement 60×20, il faut 80×24).', Canvas::stripAnsi($content));

        $lines = explode("\n", substr($content, strlen(Frame::CLEAR)));
        $this->assertLessThanOrEqual(20, count($lines));

        foreach ($lines as $line) {
            $this->assertLessThan(60, Canvas::width($line));
        }
    }

    public function test_an_unchanged_page_answers_204_to_a_refresh(): void
    {
        $first = $this->live('/live/aide', 80, 24);
        $etag = (string) $first->headers->get('X-Musee-Etag');

        $this->assertNotSame('', $etag);

        $refresh = $this->live('/live/aide', 80, 24, ['X-Musee-If' => $etag]);
        $refresh->assertNoContent()->assertHeader('X-Musee-Keys', 'm=GET:/live/plan ?=GET:/live/aide q=QUIT');

        $this->live('/live/aide', 80, 24, ['X-Musee-If' => 'ancien'])->assertOk();
    }

    public function test_goodbye_has_no_key_so_the_script_stops(): void
    {
        $response = $this->live('/live/au-revoir', 80, 24);

        $response->assertOk()->assertHeader('X-Musee-Keys', '');
        $this->assertImage((string) $response->getContent(), 80, 24);
        $this->assertStringContainsString('Kairo · serviable', Canvas::stripAnsi((string) $response->getContent()));
    }

    public function test_live_errors_get_the_live_error_image_not_the_classic_screen(): void
    {
        $response = $this->live('/live/nulle-part', 80, 24);
        $content = (string) $response->getContent();

        $response->assertNotFound()->assertHeader('X-Musee-Keys', 'r=RETRY q=QUIT');

        $this->assertImage($content, 80, 24);
        $this->assertStringContainsString('Oups !', Canvas::stripAnsi($content));
        $this->assertStringNotContainsString('Salle introuvable', $content);
    }

    public function test_the_script_url_is_never_replaced_by_a_classic_screen(): void
    {
        $this->getTerminal('/go')
            ->assertOk()
            ->assertDontSee('Pas encore disponible en terminal');
    }

    public function test_classic_screens_still_never_move_the_cursor(): void
    {
        $this->assertStringNotContainsString("\e[H", (string) $this->getTerminal('/aide')->getContent());
    }

    public function test_key_map_serializes_targets_and_draws_the_same_keys(): void
    {
        $keys = (new KeyMap)
            ->get('left', '/live/annee/2025', '2025')
            ->post('v', '/live/annee/2026/vote', '♥ voter')
            ->retry()
            ->quit();

        $this->assertSame('left=GET:/live/annee/2025 v=POST:/live/annee/2026/vote r=RETRY q=QUIT', $keys->header());
        $this->assertSame(' ← 2025   v ♥ voter   r réessayer   q quitter', $keys->bar(new Canvas(colors: false)));
        $this->assertSame('POST:/live/annee/2026/vote', $keys->targetFor('v'));
        $this->assertNull($keys->targetFor('x'));
    }

    public function test_key_map_refuses_keys_the_script_cannot_parse(): void
    {
        foreach (['=', ' ', 'ab', 'é'] as $key) {
            try {
                (new KeyMap)->quit($key);
                $this->fail("La touche « {$key} » aurait dû être refusée.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function live(string $uri, int $cols, int $lines, array $headers = []): TestResponse
    {
        return $this->getTerminal($uri, ['X-Musee-Cols' => (string) $cols, 'X-Musee-Lines' => (string) $lines, ...$headers]);
    }

    /**
     * Une image : effacement d'écran en tête, exactement `$lines` lignes d'au plus `$cols` colonnes, aucune balise.
     */
    private function assertImage(string $content, int $cols, int $lines): void
    {
        $this->assertStringStartsWith(Frame::CLEAR, $content);
        $this->assertStringNotContainsString('<', $content);
        $this->assertStringNotContainsString("\x07", $content, 'aucun bip hors de la finale');

        $rows = explode("\n", substr($content, strlen(Frame::CLEAR)));
        $this->assertCount($lines, $rows);

        foreach ($rows as $number => $row) {
            $this->assertLessThanOrEqual($cols, Canvas::width($row), "ligne {$number}");
        }
    }

    /**
     * Chaque touche de X-Musee-Keys est écrite dans la barre du bas (une seule source).
     *
     * @param  TestResponse<Response>  $response
     */
    private function assertKeyBarMatchesHeader(TestResponse $response): void
    {
        $rows = explode("\n", Canvas::stripAnsi((string) $response->getContent()));
        $bar = end($rows);

        foreach (explode(' ', (string) $response->headers->get('X-Musee-Keys')) as $pair) {
            $key = explode('=', $pair, 2)[0];
            $this->assertStringContainsString(KeyMap::NAMED_KEYS[$key] ?? $key, $bar);
        }
    }
}
