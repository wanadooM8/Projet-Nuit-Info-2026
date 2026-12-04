<?php

namespace Tests\Feature\Live;

use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * La salle live à onglets (`/live/annee/{year}/{onglet?}`, TRM-24).
 */
class LiveYearTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    private const TABS = ['objet', 'histoire', 'kairo', 'savoir'];

    public function test_every_room_and_tab_fits_in_80x24_and_120x40(): void
    {
        foreach ([[80, 24], [120, 40]] as [$cols, $lines]) {
            foreach (range(2006, 2046) as $year) {
                foreach (self::TABS as $tab) {
                    $response = $this->live("/live/annee/{$year}/{$tab}", $cols, $lines);

                    $response->assertOk();
                    $this->assertImage((string) $response->getContent(), $cols, $lines, "{$year}/{$tab} en {$cols}×{$lines}");
                }
            }
        }

        $this->assertSame([], Canvas::unknownGlyphs());
    }

    public function test_arrows_change_the_year_and_numbers_change_the_tab(): void
    {
        $keys = (string) $this->live('/live/annee/2012', 80, 24)->assertOk()->headers->get('X-Musee-Keys');

        $this->assertStringContainsString('left=GET:/live/annee/2011/objet', $keys);
        $this->assertStringContainsString('right=GET:/live/annee/2013/objet', $keys);
        $this->assertStringContainsString('down=GET:/live/annee/2012/histoire', $keys);
        $this->assertStringContainsString('up=GET:/live/annee/2012/savoir', $keys);
        $this->assertStringContainsString('3=GET:/live/annee/2012/kairo', $keys);
        $this->assertStringContainsString('q=QUIT', $keys);

        $first = (string) $this->live('/live/annee/2006/kairo', 80, 24)->headers->get('X-Musee-Keys');
        $this->assertStringNotContainsString('left=', $first);
        $this->assertStringContainsString('right=GET:/live/annee/2007/kairo', $first, 'L\'onglet suit le changement d\'année.');

        $last = $this->live('/live/annee/2046', 80, 24)->assertOk();
        $this->assertStringNotContainsString('right=', (string) $last->headers->get('X-Musee-Keys'));
        $last->assertSee('Le Pacte de 2046');
    }

    public function test_tabs_show_the_object_the_story_kairo_and_the_facts(): void
    {
        $this->live('/live/annee/2012/objet?nocolor', 80, 24)->assertSee('[1 Objet]')->assertSee('CRISPR-Cas9');
        $this->live('/live/annee/2012/histoire?nocolor', 80, 24)->assertSee('[2 Histoire]')->assertSee('Emmanuelle Charpentier');
        $this->live('/live/annee/2012/kairo?nocolor', 80, 24)->assertSee('[3 Kairo]')->assertSee('Kairo · serviable');
        $this->live('/live/annee/2012/savoir?nocolor', 80, 24)->assertSee('[4 Le saviez-vous ?]')->assertSee('Umeå');
    }

    public function test_a_long_tab_scrolls_with_j_and_k(): void
    {
        $first = $this->live('/live/annee/2018/histoire?nocolor', 80, 24)->assertOk()->assertSee('… suite : j');
        $this->assertMatchesRegularExpression('#j=GET:/live/annee/2018/histoire\?ligne=(\d+)#', (string) $first->headers->get('X-Musee-Keys'));
        preg_match('#j=GET:(\S+)#', (string) $first->headers->get('X-Musee-Keys'), $next);

        $second = $this->live($next[1], 80, 24)->assertOk();
        $this->assertImage((string) $second->getContent(), 80, 24, 'page 2');
        $this->assertStringContainsString('k=GET:/live/annee/2018/histoire?ligne=0', (string) $second->headers->get('X-Musee-Keys'));
    }

    public function test_changing_year_plays_a_short_transition_except_in_calm_mode(): void
    {
        $animated = $this->live('/live/annee/2043', 80, 24, ['X-Musee-Touche' => 'right'])->assertOk();
        $content = $animated->streamedContent();
        $this->assertGreaterThanOrEqual(5, substr_count($content, Frame::CLEAR), '4 images de transition puis la salle.');
        $this->assertStringContainsString('left=GET:/live/annee/2042/objet', (string) $animated->headers->get('X-Musee-Keys'));

        foreach (explode(Frame::CLEAR, $content) as $index => $image) {
            if ($index > 0) {
                $this->assertImage(Frame::CLEAR.$image, 80, 24, "image {$index}");
            }
        }

        $calm = $this->live('/live/annee/2043', 80, 24, ['X-Musee-Touche' => 'right', 'X-Musee-Calme' => '1'])->assertOk();
        $this->assertSame(1, substr_count((string) $calm->getContent(), Frame::CLEAR), 'En calme, seulement la salle.');
    }

    public function test_unchanged_room_answers_204_and_unknown_year_gets_the_live_error(): void
    {
        $first = $this->live('/live/annee/2020', 80, 24);
        $etag = (string) $first->headers->get('X-Musee-Etag');
        $name = (string) config('session.cookie');
        $this->withCookie($name, (string) $first->getCookie($name)?->getValue());

        $this->live('/live/annee/2020', 80, 24, ['X-Musee-If' => $etag])->assertNoContent();

        $missing = $this->live('/live/annee/2050', 80, 24);
        $missing->assertStatus(Response::HTTP_NOT_FOUND);
        $this->assertStringContainsString('r=RETRY', (string) $missing->headers->get('X-Musee-Keys'));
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
    private function assertImage(string $content, int $cols, int $lines, string $label): void
    {
        $this->assertStringStartsWith(Frame::CLEAR, $content, $label);
        $this->assertStringNotContainsString('<', $content, $label);

        $rows = explode("\n", substr($content, strlen(Frame::CLEAR)));
        $this->assertCount($lines, $rows, $label);

        foreach ($rows as $number => $row) {
            $this->assertLessThanOrEqual($cols, Canvas::width($row), "{$label}, ligne {$number}");
        }
    }
}
