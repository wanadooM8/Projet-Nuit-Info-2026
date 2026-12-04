<?php

namespace Tests\Feature\Live;

use App\Terminal\Live\Presence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Les visiteurs présents en direct (TRM-26) : cache sous verrou, purge à 120 s, affichage dans le cadre.
 */
class LivePresenceTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    public function test_visitors_are_counted_per_session_and_per_room(): void
    {
        $this->assertSame(['total' => 1, 'here' => 1], Presence::touch($this->visitor('a'), 2026));
        $this->assertSame(['total' => 2, 'here' => 2], Presence::touch($this->visitor('b'), 2026));
        $this->assertSame(['total' => 3, 'here' => 1], Presence::touch($this->visitor('c'), 2012));
        $this->assertSame(['total' => 3, 'here' => 1], Presence::touch($this->visitor('a'), 2030), 'Un visiteur qui change de salle ne compte qu\'une fois.');
    }

    public function test_silent_visitors_leave_after_120_seconds(): void
    {
        Presence::touch($this->visitor('a'), 2026);
        Presence::touch($this->visitor('b'), 2026);

        $this->travel(Presence::TTL_SECONDS + 1)->seconds();

        $this->assertSame(['total' => 1, 'here' => 1], Presence::touch($this->visitor('c'), 2026));
    }

    public function test_label_is_hidden_when_alone(): void
    {
        $this->assertSame('', Presence::label(['total' => 1, 'here' => 1]));
        $this->assertSame('3 visiteurs', Presence::label(['total' => 3, 'here' => 1]));
        $this->assertSame('3 visiteurs · 2 ici', Presence::label(['total' => 3, 'here' => 2]));
    }

    public function test_the_room_frame_shows_who_is_here(): void
    {
        $headers = ['X-Musee-Cols' => '80', 'X-Musee-Lines' => '24'];

        $this->getTerminal('/live/annee/2026?nocolor', $headers)->assertOk()->assertDontSee('visiteurs');
        $this->getTerminal('/live/annee/2026?nocolor', $headers)->assertOk()->assertSee('2 visiteurs · 2 ici');
    }

    private function visitor(string $id): Request
    {
        $request = Request::create('/live/annee/2026');
        $session = new Store('test', new ArraySessionHandler(10), str_pad($id, 40, 'x'));
        $request->setLaravelSession($session);

        return $request;
    }
}
