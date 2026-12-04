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
            ->assertSee('LE PLAN · 41 SALLES · 2006 → 2046')
            ->assertSee('ÉPOQUE 1 · L\'écran partout · 2006–2015', false)
            ->assertSee('ÉPOQUE 4 · La Terre réparée · 2036–2046')
            ->assertSee('► 2026 ♦ Le Prompt · vous arrivez ici')
            ->assertSee('Plan du musée · ● réel  ♦ présent  ○ imaginé')
            ->assertSee('/annee/2012');

        $content = (string) $response->getContent();

        foreach (range(2006, 2046) as $year) {
            $this->assertMatchesRegularExpression("/^ . {$year} [●♦○] /mu", $content);
        }

        $this->assertStringEndsWith("/aide\n\n", $content, 'Le bas de l\'écran donne les commandes à taper ensuite.');
    }

    public function test_it_shows_votes_next_to_the_room(): void
    {
        ExhibitVote::query()->create(['year' => 2027, 'count' => 7]);

        $response = $this->getTerminal('/plan?nocolor');

        $this->assertMatchesRegularExpression('/2027 ○ .* ▪+ 7$/mu', (string) $response->getContent());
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

        $this->assertStringContainsString('Top 5 · les salles les plus aimées', $content);
        $this->assertMatchesRegularExpression('/1  2021  .*♥ 9$/mu', $content);
        $this->assertMatchesRegularExpression('/5  2040  .*♥ 2$/mu', $content);
        $this->assertDoesNotMatchRegularExpression('/\d  2030  /u', $content);
        $this->assertMatchesRegularExpression('/^ +│  2021  │$/mu', $content, 'La 1re salle est en haut du podium.');
        $this->assertMatchesRegularExpression('/^ +│  2024  │        │  2008  │ /mu', $content, 'La 2e à gauche, la 3e à droite.');
    }

    public function test_it_invites_to_vote_when_nobody_voted(): void
    {
        $content = (string) $this->assertTerminalScreen($this->getTerminal('/plan?nocolor'))->getContent();

        $this->assertStringContainsString('Aucun vote pour l\'instant', $content);
        $this->assertMatchesRegularExpression('/│  ····  │/u', $content, 'Le podium reste vide.');
        $this->assertMatchesRegularExpression('/Voter ♥ +curl -sL -d "" \S+\/annee\/2026\/vote$/mu', $content);
    }

    public function test_simple_mode_drops_the_podium_drawing_but_keeps_the_top_five(): void
    {
        ExhibitVote::query()->create(['year' => 2012, 'count' => 3]);

        $content = (string) $this->assertTerminalScreen($this->getTerminal('/plan?simple&nocolor'))->getContent();

        $this->assertStringContainsString('Top 5 · les salles les plus aimées', $content);
        $this->assertMatchesRegularExpression('/^1 +2012 +CRISPR/mu', $content);
        $this->assertDoesNotMatchRegularExpression('/^ *\d( +\d)?$/mu', $content, 'Pas de numéros de marche orphelins.');
    }

    public function test_it_fits_with_colors_in_both_palettes_with_and_without_votes(): void
    {
        $this->assertTerminalScreen($this->getTerminal('/plan?couleurs=16'))->assertOk();

        foreach ([2026 => 1234, 2012 => 7, 2020 => 5] as $year => $count) {
            ExhibitVote::query()->create(['year' => $year, 'count' => $count]);
        }

        $this->assertTerminalScreen($this->getTerminal('/plan'))->assertOk();
        $this->assertTerminalScreen($this->getTerminal('/plan?couleurs=16'))->assertOk();
        $this->assertTerminalScreen($this->getTerminal('/plan?nocolor'))->assertOk()
            ->assertSee('▪▪▪▪▪▪ 1234');
    }
}
