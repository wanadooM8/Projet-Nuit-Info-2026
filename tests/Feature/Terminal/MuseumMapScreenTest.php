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
}
