<?php

namespace Tests\Feature\Ai;

use App\Ai\MascotBrain;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class MascotBrainTest extends TestCase
{
    private MascotBrain $brain;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->brain = $this->app->make(MascotBrain::class);
    }

    public function test_bluff_uses_the_line_written_in_the_exhibit_sheet(): void
    {
        $exhibit = $this->exhibit(2012, bluff: 'CRISPR a été découvert dans un yaourt.');

        $this->assertSame('CRISPR a été découvert dans un yaourt.', $this->brain->bluffAbout($exhibit));
    }

    public function test_bluff_falls_back_to_a_template_about_the_exhibit_with_a_wrong_year(): void
    {
        $exhibit = $this->exhibit(2040);

        $bluff = $this->brain->bluffAbout($exhibit);

        $this->assertStringContainsString('Objet test 2040', $bluff);
        $this->assertStringNotContainsString('{', $bluff);
        $this->assertSame($bluff, $this->brain->bluffAbout($exhibit), 'Même entrée, même sortie.');
        $this->assertNotContains($this->otherYearIn($bluff), [null, 2040]);
    }

    public function test_bluff_tone_follows_the_malice_of_the_year(): void
    {
        $repository = $this->app->make(ExhibitRepository::class);
        $calm = $this->brain->bluffAbout($this->exhibit(2008));
        $menacing = $this->brain->bluffAbout($this->exhibit(2046));

        $this->assertSame(0, $repository->maliceFor(2008));
        $this->assertSame(5, $repository->maliceFor(2046));
        $this->assertNotSame(
            str_replace(['2008', 'Objet test'], '', $calm),
            str_replace(['2046', 'Objet test'], '', $menacing),
        );
    }

    public function test_beginner_explanation_annotates_jargon_once_and_keeps_the_text(): void
    {
        $text = 'Vélo gravel avec pneus tubeless et mono-plateau. Le gravel aime les chemins.';

        $explained = $this->brain->explainFor('beginner', $text);

        $this->assertStringContainsString('gravel (un vélo de route fait aussi pour les chemins)', $explained);
        $this->assertSame(1, substr_count($explained, '(un vélo de route'));
        $this->assertStringContainsString('pneus tubeless (des pneus sans chambre à air', $explained);
        $this->assertStringNotContainsString('tubeless (sans chambre à air)', $explained);
        $this->assertStringContainsString('mono-plateau (un seul plateau', $explained);
        $this->assertStringContainsString('Le gravel aime les chemins.', $explained);
        $this->assertSame($explained, $this->brain->explainFor('beginner', $text));
    }

    public function test_expert_explanation_keeps_the_text_without_glossary(): void
    {
        $text = 'Cadre aluminium 6061, transmission mono-plateau 1×11.';

        $explained = $this->brain->explainFor('expert', $text);

        $this->assertStringEndsWith($text, $explained);
        $this->assertStringNotContainsString('(', $explained);
        $this->assertNotSame($explained, $this->brain->explainFor('beginner', $text));
    }

    public function test_unknown_level_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->brain->explainFor('pro', 'Texte.');
    }

    public function test_reviews_are_ranked_differently_for_beginners_and_experts(): void
    {
        $reviews = [
            ['author' => 'A', 'rating' => 4, 'text' => 'Très facile à prendre en main, confortable dès la première sortie.'],
            ['author' => 'B', 'rating' => 4, 'text' => 'Après 1 200 km et 15 000 m de dénivelé : géométrie stable, transmission précise, rigidité correcte du cadre, réglage des freins à reprendre au bout de 500 km. Bonne durabilité des pneus.'],
            ['author' => 'C', 'rating' => 1, 'text' => 'Bof.'],
        ];

        $forBeginner = array_column($this->brain->rankReviews($reviews, 'beginner'), 'author');
        $forExpert = array_column($this->brain->rankReviews($reviews, 'expert'), 'author');

        $this->assertSame(['A', 'B', 'C'], $forBeginner);
        $this->assertSame(['B', 'A', 'C'], $forExpert);
    }

    public function test_review_ranking_is_stable_and_tolerates_missing_fields(): void
    {
        $reviews = [
            ['author' => 'X', 'comment' => 'Simple.'],
            ['author' => 'Y'],
            ['author' => 'Z', 'comment' => 'Simple.'],
        ];

        $ranked = array_column($this->brain->rankReviews($reviews, 'beginner'), 'author');

        $this->assertSame(['X', 'Z', 'Y'], $ranked);
        $this->assertSame([], $this->brain->rankReviews([], 'expert'));
    }

    private function exhibit(int $year, string $bluff = ''): Exhibit
    {
        return Exhibit::fromArray([
            'year' => $year,
            'slug' => "objet-test-{$year}",
            'title' => "Objet test {$year}",
            'mascot' => ['comment' => '', 'bluff' => $bluff],
        ]);
    }

    private function otherYearIn(string $text): ?int
    {
        preg_match_all('/\b(20\d\d)\b/', $text, $matches);

        foreach ($matches[1] as $found) {
            if ((int) $found !== 2040) {
                return (int) $found;
            }
        }

        return null;
    }
}
