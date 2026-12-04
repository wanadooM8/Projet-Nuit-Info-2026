<?php

namespace App\Terminal\Live\Screens;

use App\Models\ExhibitVote;
use App\Museum\Era;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use App\Terminal\Live\KeyMap;
use App\Terminal\Live\LiveResponse;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le plan live (`/live/plan/{année}`) : une époque à la fois, ses salles en liste, l'année choisie en
 * surbrillance aux couleurs de l'époque, la frise 2006 → 2046 et les salles les plus aimées si la place
 * le permet.
 *
 * Touches : `↑ ↓` une année (en boucle dans l'époque), `← →` l'époque voisine (même rang), `Entrée`
 * la salle (dès que `live.year` existe), `?` l'aide, `q`. Depuis n'importe quelle année, toute autre
 * année est à 3 changements d'époque et 5 années au plus : moins de 10 touches avec `Entrée`.
 *
 * ```text
 *  [1 2006–2015]  2 2016–2025   3 2026–2035   4 2036–2046
 *
 *  2006 ═════●══════════…═══ 2046   ← frise (si la place le permet)
 *
 *  ÉPOQUE 1 · L'écran partout · 2006–2015                       ● ○ ○ ○
 *  ► 2006  Le titre de l'objet                                      ♥ 3
 *    2007  …
 *
 *  Les plus aimées : 2012 ♥ 9 · 2030 ♥ 5 · 2041 ♥ 1
 * ```
 */
final class MapFrame
{
    public static function render(Request $request, ExhibitRepository $exhibits, int $year): Response
    {
        $canvas = Canvas::forRequest($request);
        [$cols, $lines] = LiveResponse::size($request);
        $width = max(Frame::MIN_COLS, min(Frame::MAX_COLS, $cols)) - 2;
        $height = max(Frame::MIN_LINES, min(Frame::MAX_LINES, $lines)) - Frame::CHROME_LINES;

        $era = $exhibits->eraFor($year);
        $eras = $exhibits->eras();
        $counts = ExhibitVote::countsByYear();

        $content = [
            ...array_map(static fn (string $line): string => ' '.$line, Band::era($canvas, $era, '', $width)),
            ...self::rooms($canvas, $exhibits, $era, $year, $counts, $width),
        ];

        $timeline = ['', ...array_map(static fn (string $line): string => ' '.$line, Timeline::render($canvas, $year, $width)), ''];

        if (count($content) + count($timeline) <= $height) {
            $content = [...$timeline, ...$content];
        }

        $favorites = self::favorites($canvas, $counts);

        if ($favorites !== null && count($content) + 2 <= $height) {
            array_push($content, '', $favorites);
        }

        return LiveResponse::page($request, ['Plan', (string) $year], $content, self::keys($era, $eras, $year), [
            'tabs' => self::tabs($canvas, $eras, $era),
            'era' => $era->id,
        ]);
    }

    /**
     * @param  array<int, Era>  $eras
     */
    private static function keys(Era $era, array $eras, int $year): KeyMap
    {
        $years = $era->years();
        $index = (int) array_search($year, $years, true);
        $above = $years[($index - 1 + count($years)) % count($years)];
        $below = $years[($index + 1) % count($years)];
        $keys = (new KeyMap)
            ->get('up', "/live/plan/{$above}", (string) $above)
            ->get('down', "/live/plan/{$below}", (string) $below);

        foreach (['left' => $eras[$era->id - 1] ?? null, 'right' => $eras[$era->id + 1] ?? null] as $key => $neighbour) {
            if ($neighbour !== null) {
                $target = min($neighbour->endYear, $neighbour->startYear + $index);
                $keys->get($key, "/live/plan/{$target}", 'époque '.$neighbour->id);
            }
        }

        if (Route::has('live.year')) {
            $keys->get('enter', "/live/annee/{$year}", 'salle '.$year);
        }

        return $keys->get('?', '/live/aide', 'aide')->quit();
    }

    /**
     * Les salles de l'époque, l'année choisie en surbrillance (`►` sans couleurs).
     *
     * @param  array<int, int>  $counts
     * @return list<string>
     */
    private static function rooms(Canvas $canvas, ExhibitRepository $exhibits, Era $era, int $year, array $counts, int $width): array
    {
        $rows = [];

        foreach ($exhibits->forEra($era->id) as $exhibit) {
            $votes = ($counts[$exhibit->year] ?? 0) > 0 ? '♥ '.$counts[$exhibit->year] : '';
            $selected = $exhibit->year === $year;
            $text = ($selected ? '► ' : '  ').$exhibit->year.'  '.$exhibit->title;
            $row = $canvas->pad($canvas->fit($text, $width - 10), $width - 8).str_pad($votes, 8 + strlen($votes) - mb_strlen($votes), ' ', STR_PAD_LEFT);

            $rows[] = ' '.($selected ? $canvas->style($row, "bold fg:era{$era->id}-on bg:era{$era->id}") : $row);
        }

        return $rows;
    }

    /**
     * Les époques en onglets, l'époque courante aux couleurs de l'époque.
     *
     * @param  array<int, Era>  $eras
     */
    private static function tabs(Canvas $canvas, array $eras, Era $current): string
    {
        $tabs = [];

        foreach ($eras as $era) {
            $label = " {$era->id} {$era->startYear}–{$era->endYear} ";
            $tabs[] = $era->id === $current->id
                ? $canvas->style('['.trim($label).']', "bold fg:era{$era->id}-on bg:era{$era->id}")
                : $label;
        }

        return ' '.implode('  ', $tabs);
    }

    /**
     * @param  array<int, int>  $counts
     */
    private static function favorites(Canvas $canvas, array $counts): ?string
    {
        $counts = array_filter($counts, static fn (int $count): bool => $count > 0);

        if ($counts === []) {
            return null;
        }

        arsort($counts);
        $top = [];

        foreach (array_slice($counts, 0, 3, true) as $year => $count) {
            $top[] = $year.' '.$canvas->style('♥', 'fg:love').' '.$count;
        }

        return ' Les plus aimées : '.implode(' · ', $top);
    }
}
