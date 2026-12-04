<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\Columns;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran terminal du plan (`/plan`, design.md § 12) : le bandeau du plan, le top 3 sur un podium
 * à côté du top 5, la frise 2006 → 2046, puis les 41 salles sous le bandeau de leur époque
 * (`année ● titre`, barre de votes, `►` sur l'arrivée en 2026), et en bas la légende et les commandes.
 */
final class MuseumMapScreen implements Screen
{
    private const ARRIVAL_YEAR = Timeline::ARRIVAL_YEAR;

    /** Nombre de salles du top (le podium en montre les 3 premières). */
    private const TOP_SIZE = 5;

    /** Largeur de la colonne du podium, à gauche du top 5. */
    private const PODIUM_COLUMN = 34;

    /** Largeur d'une marche du podium (entre ses traits). */
    private const STEP_WIDTH = 8;

    /** Barre de votes en fin de ligne : 6 `▪` au plus, puis le nombre (« ▪▪▪▪▪▪ 1234 »). */
    private const VOTE_BAR_MAX = 6;

    private const VOTES_WIDTH = 11;

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $votes = array_filter(ExhibitVote::countsByYear(), static fn (int $count): bool => $count > 0);
        arsort($votes);
        $top = array_slice($votes, 0, self::TOP_SIZE, true);
        $maxVotes = $votes === [] ? 0 : max($votes);

        $lines = [
            ...Band::plain($canvas, 'LE PLAN · 41 SALLES · 2006 → 2046', '● ● ● ●  arrivée '.self::ARRIVAL_YEAR),
            '',
            ...Columns::pair(
                $canvas,
                $canvas->simple ? [] : $this->podium($canvas, array_keys($top)),
                $this->topList($canvas, $top, Canvas::WIDTH - self::PODIUM_COLUMN - 2),
                self::PODIUM_COLUMN,
            ),
        ];

        if ($top === []) {
            $lines[] = '';
            array_push($lines, ...CommandList::render($canvas, [
                'Voter ♥' => Commands::curl(['method' => 'POST', 'path' => '/annee/'.self::ARRIVAL_YEAR.'/vote']),
            ]));
        }

        $lines[] = '';

        foreach (Timeline::render($canvas, self::ARRIVAL_YEAR, Canvas::WIDTH, false) as $timelineLine) {
            $lines[] = $canvas->center($timelineLine);
        }

        foreach ($this->exhibits->eras() as $era) {
            $lines[] = '';
            array_push($lines, ...Band::era($canvas, $era));

            foreach ($this->exhibits->forEra($era->id) as $exhibit) {
                $lines[] = $this->roomLine($canvas, $exhibit, $votes[$exhibit->year] ?? 0, $maxVotes);
            }
        }

        $lines[] = '';
        $lines[] = $canvas->style(' Plan du musée · ● réel  ♦ présent  ○ imaginé  ► arrivée  ▪ votes', 'dim');
        array_push($lines, ...CommandList::render($canvas, [
            'Une salle' => Commands::curl(['method' => 'GET', 'path' => '/annee/2012']),
            'L\'accueil' => Commands::curl(['method' => 'GET', 'path' => '/']),
            'L\'aide' => Commands::curl(['method' => 'GET', 'path' => '/aide']),
        ]));
        $lines[] = '';

        return $canvas->render($lines);
    }

    /**
     * Le podium du top 3 : la 1ʳᵉ salle au centre et plus haut, la 2ᵉ à gauche, la 3ᵉ à droite ;
     * chaque année aux couleurs de son époque, une marche vide tant que personne n'y est monté.
     * Absent en `?simple` : c'est un dessin, le top 5 dit la même chose en texte.
     *
     * @param  list<int>  $years  années du top, de la plus aimée à la moins aimée
     * @return list<string>
     */
    private function podium(Canvas $canvas, array $years): array
    {
        if ($canvas->simple) {
            return [];
        }

        [$first, $second, $third] = [
            $this->stepLabel($canvas, $years[0] ?? null),
            $this->stepLabel($canvas, $years[1] ?? null),
            $this->stepLabel($canvas, $years[2] ?? null),
        ];

        $bar = str_repeat('─', self::STEP_WIDTH);
        $blank = str_repeat(' ', self::STEP_WIDTH);
        $indent = '   ';
        $step = str_repeat(' ', self::STEP_WIDTH + 1);

        return [
            $indent.$step.'┌'.$bar.'┐',
            $indent.$step.'│'.$first.'│',
            $indent.'┌'.$bar.'┤'.$this->rank($canvas, 1).'├'.$bar.'┐',
            $indent.'│'.$second.'│'.$blank.'│'.$third.'│',
            $indent.'│'.$this->rank($canvas, 2).'│'.$blank.'│'.$this->rank($canvas, 3).'│',
            $indent.'└'.$bar.'┴'.$bar.'┴'.$bar.'┘',
        ];
    }

    /**
     * L'année d'une marche, centrée sur sa largeur, en bandeau aux couleurs de son époque.
     */
    private function stepLabel(Canvas $canvas, ?int $year): string
    {
        if ($year === null) {
            return $canvas->style(mb_str_pad('····', self::STEP_WIDTH, ' ', STR_PAD_BOTH), 'dim');
        }

        $era = $this->exhibits->eraFor($year)->id;

        return $canvas->style(str_pad((string) $year, self::STEP_WIDTH, ' ', STR_PAD_BOTH), "bold fg:era{$era}-on bg:era{$era}");
    }

    private function rank(Canvas $canvas, int $rank): string
    {
        return $canvas->bold(str_pad((string) $rank, self::STEP_WIDTH, ' ', STR_PAD_BOTH));
    }

    /**
     * « 1  2026  Le Prompt ........... ♥ 12 », ou l'invitation à voter quand personne n'a voté.
     *
     * @param  array<int, int>  $top  année => votes, du plus aimé au moins aimé
     * @return list<string>
     */
    private function topList(Canvas $canvas, array $top, int $width): array
    {
        $lines = [$canvas->bold('Top 5 · les salles les plus aimées'), ''];

        if ($top === []) {
            return [
                ...$lines,
                'Aucun vote pour l\'instant : le podium',
                'attend sa première salle. Le premier',
                $canvas->style('♥', 'bold fg:love').' sera peut-être le tien, depuis',
                'n\'importe quelle salle ou avec la',
                'commande ci-dessous.',
            ];
        }

        $rank = 1;

        foreach ($top as $year => $count) {
            $prefix = $canvas->bold((string) $rank++).'  '.$canvas->bold((string) $year).'  ';
            $counter = $canvas->style('♥ '.$count, 'bold fg:love');
            $titleWidth = $width - Canvas::width($prefix) - Canvas::width($counter) - 1;
            $title = $canvas->fit($this->exhibits->find($year)->title, max(1, $titleWidth - 2));
            $leader = ' '.str_repeat('.', max(0, $titleWidth - Canvas::width($title) - 1));

            $lines[] = $prefix.$title.$canvas->style($leader, 'dim').' '.$counter;
        }

        return $lines;
    }

    /**
     * «  ► 2026 ♦ Le Prompt · vous arrivez ici           ▪▪▪▪ 12 », titre rogné proprement.
     */
    private function roomLine(Canvas $canvas, Exhibit $exhibit, int $votes, int $maxVotes): string
    {
        $arrival = $exhibit->year === self::ARRIVAL_YEAR;
        $prefix = ' '.($arrival ? $canvas->bold('►') : ' ').' '
            .$canvas->bold((string) $exhibit->year).' '.$this->kindMarker($canvas, $exhibit->kind).' ';
        $titleWidth = Canvas::WIDTH - Canvas::width($prefix) - self::VOTES_WIDTH - 1;

        if ($exhibit->isPlaceholder) {
            $title = $canvas->style('salle en travaux', 'dim');
        } elseif ($arrival) {
            $suffix = ' · vous arrivez ici';
            $title = $canvas->fit($exhibit->title, $titleWidth - Canvas::width($suffix)).$canvas->bold($suffix);
        } else {
            $title = $canvas->fit($exhibit->title, $titleWidth);
        }

        return $prefix.$canvas->pad($title, $titleWidth).' '.$this->voteBar($canvas, $votes, $maxVotes);
    }

    /**
     * « ▪▪▪ 3 » calé à droite : une barre proportionnelle à la salle la plus aimée, rien sans vote.
     */
    private function voteBar(Canvas $canvas, int $votes, int $maxVotes): string
    {
        if ($votes <= 0) {
            return '';
        }

        $squares = str_repeat('▪', max(1, (int) round(self::VOTE_BAR_MAX * $votes / max(1, $maxVotes))));
        $padding = str_repeat(' ', max(0, self::VOTES_WIDTH - Canvas::width($squares.' '.$votes)));

        return $padding.$canvas->style($squares, 'fg:love').' '.$canvas->bold((string) $votes);
    }

    private function kindMarker(Canvas $canvas, string $kind): string
    {
        return match ($kind) {
            'real' => '●',
            'present' => $canvas->bold('♦'),
            default => '○',
        };
    }
}
