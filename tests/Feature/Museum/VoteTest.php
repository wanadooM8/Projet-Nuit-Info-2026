<?php

namespace Tests\Feature\Museum;

use App\Models\ExhibitVote;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VoteTest extends TestCase
{
    public function test_a_vote_increments_the_counter(): void
    {
        $this->postJson(route('museum.vote', ['year' => 2012]))
            ->assertOk()
            ->assertJson(['year' => 2012, 'count' => 1, 'voted' => true]);

        $this->assertSame(1, ExhibitVote::countsByYear()[2012]);
    }

    public function test_votes_add_up_across_visitors(): void
    {
        ExhibitVote::factory()->create(['year' => 2020, 'count' => 41]);

        $this->postJson(route('museum.vote', ['year' => 2020]))->assertJson(['count' => 42]);
    }

    public function test_a_visitor_cannot_vote_twice_for_the_same_year(): void
    {
        $this->postJson(route('museum.vote', ['year' => 2012]))->assertOk();
        $this->postJson(route('museum.vote', ['year' => 2012]))
            ->assertStatus(409)
            ->assertJson(['count' => 1]);

        $this->assertSame(1, ExhibitVote::countsByYear()[2012]);
    }

    public function test_a_visitor_can_vote_for_different_years(): void
    {
        $this->postJson(route('museum.vote', ['year' => 2012]))->assertOk();
        $this->postJson(route('museum.vote', ['year' => 2013]))->assertOk();

        $this->assertSame([2012 => 1, 2013 => 1], ExhibitVote::countsByYear());
    }

    public function test_voting_is_throttled(): void
    {
        $statuses = [];

        foreach (range(2006, 2030) as $year) {
            $statuses[] = $this->postJson(route('museum.vote', ['year' => $year]))->status();
        }

        $this->assertContains(429, $statuses);
        $this->assertSame(200, $statuses[0]);
    }

    public function test_year_outside_the_museum_is_rejected(): void
    {
        $this->postJson('/annee/2050/vote')->assertNotFound();
    }

    public function test_corridor_exposes_votes_and_already_voted_years(): void
    {
        ExhibitVote::factory()->create(['year' => 2012, 'count' => 3]);
        $this->postJson(route('museum.vote', ['year' => 2013]))->assertOk();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('votes.2012', 3)
            ->where('votes.2013', 1)
            ->where('votedYears', [2013])
        );
    }

    public function test_non_json_vote_redirects_back(): void
    {
        $this->from('/annee/2012')->post(route('museum.vote', ['year' => 2012]))
            ->assertRedirect('/annee/2012');
    }
}
