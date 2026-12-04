<?php

namespace Tests\Feature\Live;

use App\Models\ExhibitVote;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Le plan live navigable : une époque à la fois, ↑↓ années, ← → époques (TRM-25).
 */
class LiveMapTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_the_plan_lists_the_era_with_the_chosen_year_highlighted(): void
    {
        $response = $this->plan('/live/plan/2041');
        $content = (string) $response->getContent();
        $plain = Canvas::stripAnsi($content);

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $this->assertStringStartsWith(Frame::CLEAR, $content);
        $this->assertCount(24, explode("\n", substr($content, strlen(Frame::CLEAR))));
        $this->assertStringContainsString('ÉPOQUE 4', $plain);
        $this->assertStringContainsString('► 2041', $plain);
        $this->assertStringContainsString('2036', $plain);
        $this->assertStringContainsString('2046', $plain);
        $this->assertStringNotContainsString('<', $content);
        $this->assertSame([
            'up' => 'GET:/live/plan/2040',
            'down' => 'GET:/live/plan/2042',
            'left' => 'GET:/live/plan/2031',
        ], array_intersect_key($this->keys($response), array_flip(['up', 'down', 'left', 'right'])));
    }

    public function test_the_plan_starts_in_2026_the_arrival_year(): void
    {
        $this->assertStringContainsString('► 2026', Canvas::stripAnsi((string) $this->plan('/live/plan')->getContent()));
    }

    public function test_up_and_down_loop_inside_the_era(): void
    {
        $this->assertSame('GET:/live/plan/2046', $this->keys($this->plan('/live/plan/2036'))['up']);
        $this->assertSame('GET:/live/plan/2036', $this->keys($this->plan('/live/plan/2046'))['down']);
        $this->assertSame('GET:/live/plan/2015', $this->keys($this->plan('/live/plan/2006'))['up']);
    }

    public function test_changing_era_keeps_the_rank_and_stops_at_both_ends(): void
    {
        $first = $this->keys($this->plan('/live/plan/2006'));
        $last = $this->keys($this->plan('/live/plan/2046'));

        $this->assertArrayNotHasKey('left', $first);
        $this->assertSame('GET:/live/plan/2016', $first['right']);
        $this->assertArrayNotHasKey('right', $last);
        $this->assertSame('GET:/live/plan/2035', $last['left'], 'la 11e salle de 2036–2046 mène à la dernière de 2026–2035');
    }

    public function test_any_year_is_reached_in_less_than_ten_keys(): void
    {
        $edges = [];

        foreach (range(ExhibitRepository::MIN_YEAR, ExhibitRepository::MAX_YEAR) as $year) {
            foreach ($this->keys($this->plan("/live/plan/{$year}")) as $target) {
                if (preg_match('#^GET:/live/plan/(\d{4})$#', $target, $match) === 1) {
                    $edges[$year][] = (int) $match[1];
                }
            }
        }

        foreach (array_keys($edges) as $start) {
            $distances = [$start => 0];
            $queue = [$start];

            while ($queue !== []) {
                $year = array_shift($queue);

                foreach ($edges[$year] ?? [] as $next) {
                    if (! isset($distances[$next])) {
                        $distances[$next] = $distances[$year] + 1;
                        $queue[] = $next;
                    }
                }
            }

            $this->assertCount(41, $distances, "toutes les salles depuis {$start}");
            $this->assertLessThan(10, max($distances) + 1, "depuis {$start} (Entrée comprise)");
        }
    }

    public function test_enter_opens_the_room_once_the_live_room_exists(): void
    {
        $keys = $this->keys($this->plan('/live/plan/2012'));

        if (Route::has('live.year')) {
            $this->assertSame('GET:/live/annee/2012', $keys['enter']);
        } else {
            $this->assertArrayNotHasKey('enter', $keys);
        }

        $this->assertSame('QUIT', $keys['q']);
    }

    public function test_the_most_loved_rooms_are_shown_when_there_is_room(): void
    {
        ExhibitVote::factory()->create(['year' => 2012, 'count' => 9]);
        ExhibitVote::factory()->create(['year' => 2030, 'count' => 4]);

        $plain = Canvas::stripAnsi((string) $this->plan('/live/plan/2026')->getContent());

        $this->assertStringContainsString('Les plus aimées : 2012 ♥ 9 · 2030 ♥ 4', $plain);
        $this->assertStringContainsString('♥ 4', $plain);
    }

    public function test_a_bigger_terminal_gets_a_bigger_plan_and_a_year_outside_gets_the_live_error(): void
    {
        $content = (string) $this->plan('/live/plan/2020', 120, 40)->getContent();

        $this->assertCount(40, explode("\n", substr($content, strlen(Frame::CLEAR))));

        $this->plan('/live/plan/2050')
            ->assertNotFound()
            ->assertHeader('X-Musee-Keys', 'r=RETRY q=QUIT');
    }

    /**
     * @return TestResponse<Response>
     */
    private function plan(string $uri, int $cols = 80, int $lines = 24): TestResponse
    {
        return $this->getTerminal($uri, ['X-Musee-Cols' => (string) $cols, 'X-Musee-Lines' => (string) $lines]);
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return array<string, string>
     */
    private function keys(TestResponse $response): array
    {
        $keys = [];

        foreach (explode(' ', (string) $response->headers->get('X-Musee-Keys')) as $pair) {
            [$key, $target] = explode('=', $pair, 2);
            $keys[$key] = $target;
        }

        return $keys;
    }
}
