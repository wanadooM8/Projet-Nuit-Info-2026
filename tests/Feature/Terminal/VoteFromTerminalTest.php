<?php

namespace Tests\Feature\Terminal;

use App\Models\ExhibitVote;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use ReflectionMethod;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class VoteFromTerminalTest extends TestCase
{
    use InteractsWithTerminal;

    public function test_terminal_vote_confirms_and_increments_web_and_terminal_totals(): void
    {
        $response = $this->postTerminal('/annee/2030/vote');

        $this->assertTerminalScreen($response)
            ->assertOk()
            ->assertSee('Vote enregistré · 2030')
            ->assertSee('Nouveau total pour 2030 : 1 ♥')
            ->assertSee('Kairo ·')
            ->assertSee('/annee/2030')
            ->assertSee('/plan');

        $this->assertTerminalScreen($this->getTerminal('/annee/2030'))
            ->assertOk()
            ->assertSee('♥ Votes pour 2030 : 1');

        $this->get('/annee/2030')->assertInertia(fn (Assert $page) => $page
            ->where('votes.2030', 1)
        );
    }

    public function test_terminal_vote_adds_to_existing_votes(): void
    {
        ExhibitVote::factory()->create(['year' => 2030, 'count' => 4]);

        $this->assertTerminalScreen($this->postTerminal('/annee/2030/vote'))
            ->assertOk()
            ->assertSee('Nouveau total pour 2030 : 5 ♥');

        $this->get('/annee/2030')->assertInertia(fn (Assert $page) => $page
            ->where('votes.2030', 5)
        );
    }

    public function test_only_terminal_clients_are_exempted_from_csrf(): void
    {
        $middleware = $this->app->make(PreventRequestForgery::class);
        $inExceptArray = new ReflectionMethod($middleware, 'inExceptArray');

        $curlRequest = Request::create('/annee/2030/vote', 'POST', server: [
            'HTTP_USER_AGENT' => 'curl/8.5.0',
        ]);
        $browserRequest = Request::create('/annee/2030/vote', 'POST', server: [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0',
        ]);

        $this->assertTrue($inExceptArray->invoke($middleware, $curlRequest));
        $this->assertFalse($inExceptArray->invoke($middleware, $browserRequest));
    }

    public function test_terminal_vote_is_still_throttled(): void
    {
        $statuses = [];

        foreach (range(2006, 2030) as $year) {
            $statuses[] = $this->postTerminal("/annee/{$year}/vote")->getStatusCode();
        }

        $this->assertSame(200, $statuses[0]);
        $this->assertContains(429, $statuses);
    }

    public function test_terminal_vote_for_invalid_year_returns_friendly_404(): void
    {
        $this->assertTerminalScreen($this->postTerminal('/annee/2050/vote'))
            ->assertNotFound()
            ->assertSee('Salle introuvable');
    }
}
