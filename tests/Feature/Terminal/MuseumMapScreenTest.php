<?php

namespace Tests\Feature\Terminal;

use App\Models\ExhibitVote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTerminal;
use Tests\TestCase;

class MuseumMapScreenTest extends TestCase
{
    use InteractsWithTerminal;
    use RefreshDatabase;

    public function test_it_lists_the_41_rooms_grouped_by_era(): void
    {
        $response = $this->getTerminal('/plan?nocolor');

        $this->assertTerminalScreen($response)
            ->assertOk()
            ->assertSee('PLAN 2006 → 2046')
            ->assertSee('ÉPOQUE 1 · L\'écran partout · 2006–2015', false)
            ->assertSee('ÉPOQUE 4 · La Terre réparée · 2036–2046')
            ->assertSee('▸ 2026 ◆ Le Prompt')
            ->assertSee('Légende')
            ->assertSee('/annee/2012');

        $content = (string) $response->getContent();

        foreach (range(2006, 2046) as $year) {
            $this->assertMatchesRegularExpression("/^. {$year} [●◆○] /mu", $content);
        }
    }

    public function test_it_shows_votes_next_to_the_room(): void
    {
        ExhibitVote::query()->create(['year' => 2027, 'count' => 7]);

        $response = $this->getTerminal('/plan?nocolor');

        $this->assertMatchesRegularExpression('/2027 ○ .*♥ 7$/mu', (string) $response->getContent());
    }

    public function test_every_line_fits_in_80_columns_with_colors(): void
    {
        $response = $this->getTerminal('/plan');

        $this->assertTerminalScreen($response)->assertOk();
        $this->assertStringContainsString("\e[", (string) $response->getContent());
    }

    public function test_it_ranks_the_five_most_voted_rooms(): void
    {
        foreach ([2012 => 3, 2021 => 9, 2024 => 5, 2030 => 1, 2040 => 2, 2008 => 4] as $year => $count) {
            ExhibitVote::query()->create(['year' => $year, 'count' => $count]);
        }

        $content = (string) $this->getTerminal('/plan?nocolor')->getContent();

        $this->assertStringContainsString('Top 5 des votes', $content);
        $this->assertMatchesRegularExpression('/1\. 2021 .*♥ 9/u', $content);
        $this->assertMatchesRegularExpression('/5\. 2040 .*♥ 2/u', $content);
        $this->assertDoesNotMatchRegularExpression('/\d\. 2030 /u', $content);
    }

    public function test_it_invites_to_vote_when_nobody_voted(): void
    {
        $this->assertStringContainsString(
            'Aucun vote pour l\'instant',
            (string) $this->getTerminal('/plan?nocolor')->getContent(),
        );
    }
}
