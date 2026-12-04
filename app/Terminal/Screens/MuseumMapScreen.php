<?php

namespace App\Terminal\Screens;

use App\Models\ExhibitVote;
use App\Museum\Era;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran terminal du plan (`/plan`) : la frise 2006 → 2046, une ligne par salle, groupée par époque.
 */
final class MuseumMapScreen implements Screen
{
    private const ARRIVAL_YEAR = 2026;

    /** Largeur réservée au compteur de votes en fin de ligne (« ♥ 999 »). */
    private const VOTES_WIDTH = 6;

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $root = $request->root();
        $votes = ExhibitVote::countsByYear();

        $lines = [
            '',
            $canvas->title('LE MUSÉE DES RÉUSSITES · PLAN 2006 → 2046'),
            $canvas->center('41 salles, une par année. Tu arrives en '.self::ARRIVAL_YEAR.'.'),
            '',
        ];

        array_push($lines, ...$this->topVotes($canvas, $votes));
        $lines[] = '';

        foreach ($this->exhibits->eras() as $era) {
            $color = $this->eraColor($era->id);
            $lines[] = $this->eraBanner($canvas, $era, $color);

            foreach ($this->exhibits->forEra($era->id) as $exhibit) {
                $lines[] = $this->roomLine($canvas, $exhibit, $color, $votes[$exhibit->year] ?? 0);
            }

            $lines[] = '';
        }

        $lines[] = $canvas->rule('─');
        $lines[] = $canvas->bold('Légende');
        $lines[] = '  '.$this->kindMarker($canvas, 'real').' objet réel    '
            .$this->kindMarker($canvas, 'present').' le présent    '
            .$this->kindMarker($canvas, 'imagined').' objet imaginé    '
            .$canvas->style('▸', 'bold').' arrivée    ♥ votes';
        $lines[] = '';
        $lines[] = $canvas->bold('Aller dans une salle').' (remplace 2012 par l\'année voulue)';
        $lines[] = '  '.$canvas->style("curl -sL {$root}/annee/2012", 'cyan');
        $lines[] = '  Accueil : '.$canvas->style("curl -sL {$root}/", 'cyan');
        $lines[] = '  Aide    : '.$canvas->style("curl -sL {$root}/aide", 'cyan');
        $lines[] = '';

        return $canvas->render($lines);
    }

    /**
     * Top 5 des objets les plus votés (♥ web + terminal), ou une invitation à voter.
     *
     * @param  array<int, int>  $votes
     * @return list<string>
     */
    private function topVotes(Canvas $canvas, array $votes): array
    {
        $votes = array_filter($votes, static fn (int $count): bool => $count > 0);
        arsort($votes);
        $top = array_slice($votes, 0, 5, true);

        if ($top === []) {
            return $canvas->box(
                'Aucun vote pour l\'instant. Le premier ♥ sera peut-être le tien : la commande pour voter est en bas de chaque salle.',
                'Top 5 des votes',
            );
        }

        $rows = [];
        $rank = 1;

        foreach ($top as $year => $count) {
            $exhibit = $this->exhibits->find($year);
            $prefix = sprintf('%d. %d  ', $rank++, $year);
            $counter = '  ♥ '.$count;
            $title = $canvas->pad($exhibit->title, Canvas::WIDTH - 4 - Canvas::width($prefix) - Canvas::width($counter));
            $rows[] = $canvas->bold($prefix).$title.$canvas->style($counter, 'magenta');
        }

        return $canvas->box($rows, 'Top 5 des votes');
    }

    private function eraBanner(Canvas $canvas, Era $era, string $color): string
    {
        $text = " ÉPOQUE {$era->id} · {$era->name} · {$era->startYear}–{$era->endYear} ";

        return $canvas->style($canvas->pad($text, Canvas::WIDTH), 'bold '.$color);
    }

    /**
     * « ▸ 2026 ◆ Le Prompt — la 20ᵉ Nuit de l'Info…        ♥ 12 », titre rogné proprement.
     */
    private function roomLine(Canvas $canvas, Exhibit $exhibit, string $color, int $votes): string
    {
        $arrival = $exhibit->year === self::ARRIVAL_YEAR;
        $prefix = ($arrival ? $canvas->style('▸', 'bold') : ' ')
            .' '.$canvas->style((string) $exhibit->year, 'bold '.$color)
            .' '.$this->kindMarker($canvas, $exhibit->kind).' ';

        $titleWidth = Canvas::WIDTH - Canvas::width($prefix) - self::VOTES_WIDTH;
        $title = $exhibit->isPlaceholder
            ? $canvas->style('salle en travaux', 'gray')
            : $exhibit->title;

        $counter = $votes > 0 ? '♥ '.$votes : '';
        $counter = str_repeat(' ', max(0, self::VOTES_WIDTH - Canvas::width($counter))).$counter;

        return $prefix.$canvas->pad($title, $titleWidth).$canvas->style($counter, 'magenta');
    }

    private function kindMarker(Canvas $canvas, string $kind): string
    {
        return match ($kind) {
            'real' => $canvas->style('●', 'green'),
            'present' => $canvas->style('◆', 'bold yellow'),
            default => $canvas->style('○', 'cyan'),
        };
    }

    private function eraColor(int $eraId): string
    {
        return match ($eraId) {
            1 => 'yellow',
            2 => 'magenta',
            3 => 'cyan',
            default => 'green',
        };
    }
}
