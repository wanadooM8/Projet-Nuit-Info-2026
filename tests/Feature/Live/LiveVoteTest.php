<?php

namespace Tests\Feature\Live;

use App\Models\ExhibitVote;
use App\Museum\VoteRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

/**
 * Le ♥ de la visite live (`POST /live/annee/{year}/vote`, TRM-26) : même compteur et même règle que le web.
 */
class LiveVoteTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    public function test_a_live_vote_counts_once_and_leads_back_to_the_room(): void
    {
        $this->postTerminal('/live/annee/2026/vote', ['q' => ''])
            ->assertStatus(Response::HTTP_SEE_OTHER)
            ->assertRedirect('/live/annee/2026/objet');

        $this->assertSame(1, (int) ExhibitVote::query()->where('year', 2026)->value('count'));

        $this->postTerminal('/live/annee/2026/vote', ['q' => ''])->assertRedirect('/live/annee/2026/objet?deja=1');

        $this->assertSame(1, (int) ExhibitVote::query()->where('year', 2026)->value('count'), 'Un seul ♥ par session et par année.');

        $this->live('/live/annee/2026/objet?deja=1&nocolor')
            ->assertOk()
            ->assertSee('Déjà voté : un seul ♥ par salle et par visiteur.')
            ->assertSee('♥ 1')
            ->assertSee('ton ♥ est compté');
    }

    public function test_the_room_offers_the_vote_key_until_the_visitor_voted(): void
    {
        $response = $this->live('/live/annee/2012/objet?nocolor')->assertOk()->assertSee('v pour voter');

        $this->assertStringContainsString('v=POST:/live/annee/2012/vote', (string) $response->headers->get('X-Musee-Keys'));
    }

    public function test_web_and_live_share_the_same_counter_and_the_refresh_shows_new_votes(): void
    {
        $first = $this->live('/live/annee/2020');
        $etag = (string) $first->headers->get('X-Musee-Etag');
        $this->keepSession($first);

        $this->live('/live/annee/2020', ['X-Musee-If' => $etag])->assertNoContent();

        ExhibitVote::cast(2020);
        ExhibitVote::cast(2020);

        $this->live('/live/annee/2020/objet?nocolor', ['X-Musee-If' => $etag])
            ->assertOk()
            ->assertSee('♥ 2');
    }

    public function test_the_vote_recorder_keeps_one_vote_per_session_and_year(): void
    {
        $session = new Store('test', new ArraySessionHandler(10));
        $recorder = new VoteRecorder;

        $this->assertSame(['count' => 1, 'alreadyVoted' => false], $recorder->record($session, 2030));
        $this->assertSame(['count' => 1, 'alreadyVoted' => true], $recorder->record($session, 2030));
        $this->assertSame(['count' => 1, 'alreadyVoted' => false], $recorder->record($session, 2031));
        $this->assertSame([2030, 2031], $recorder->votedYears($session));
        $this->assertTrue($recorder->hasVoted($session, 2031));
    }

    public function test_live_votes_have_the_same_rate_limit_as_the_web(): void
    {
        foreach (range(1, 20) as $attempt) {
            $this->postTerminal('/live/annee/2040/vote')->assertStatus(Response::HTTP_SEE_OTHER);
        }

        $limited = $this->postTerminal('/live/annee/2040/vote');
        $limited->assertStatus(Response::HTTP_TOO_MANY_REQUESTS);
        $this->assertStringContainsString('r=RETRY', (string) $limited->headers->get('X-Musee-Keys'), 'Erreur live, jamais l\'écran classique.');
    }

    /**
     * Les requêtes suivantes gardent la session de cette réponse, comme la jarre de cookies du script `/go`.
     *
     * @param  TestResponse<Response>  $response
     */
    private function keepSession(TestResponse $response): void
    {
        $name = (string) config('session.cookie');

        $this->withCookie($name, (string) $response->getCookie($name)?->getValue());
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function live(string $uri, array $headers = []): TestResponse
    {
        return $this->getTerminal($uri, ['X-Musee-Cols' => '80', 'X-Musee-Lines' => '24', ...$headers]);
    }
}
