<?php

namespace App\Terminal\Ui;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;

/**
 * La frise 2006 → 2046, le cadran des époques en texte (design.md § 6.2) : une case par année sur un
 * bandeau aux couleurs des époques (fond ET texte, quel que soit le fond du terminal), `●` sur l'année
 * courante, `♦` sur 2026 (l'arrivée du visiteur, SPEC.md § 1) ; en dessous, l'accolade de chaque
 * époque, en double trait pour l'époque courante. Sans couleurs, l'année et l'époque restent lisibles.
 *
 * `Timeline::render($canvas, 2012)` sans couleurs (72 colonnes, deux lignes de même largeur) :
 *
 *     2006 ══════●═════════════♦════════════════════ 2046  ● vous êtes en 2012
 *          ╚══ 1 ═══╝└── 2 ───┘└── 3 ───┘└─── 4 ───┘       ♦ arrivée en 2026
 *
 * La légende de droite disparaît sous 72 colonnes (ou avec `$legend = false`), les années des bouts
 * sous 51 colonnes ; sous 41 colonnes, la frise est rognée.
 */
final class Timeline
{
    public const ARRIVAL_YEAR = 2026;

    /**
     * Première année de chaque époque (design.md § 5, resources/content/eras.json).
     *
     * @var array<int, int>
     */
    private const ERA_STARTS = [1 => 2006, 2 => 2016, 3 => 2026, 4 => 2036];

    /** « 2006 » et son espace, de chaque côté du bandeau. */
    private const LABEL_WIDTH = 5;

    private const LEGEND_GAP = 2;

    /**
     * @return list<string>
     */
    public static function render(Canvas $canvas, int $year, int $width = Canvas::WIDTH, bool $legend = true): array
    {
        if ($canvas->simple) {
            $era = self::eraOf($year);
            $here = $era === null ? '' : " : vous êtes en {$year}, époque {$era} sur ".count(self::ERA_STARTS);

            return $canvas->wrap(
                'Frise '.ExhibitRepository::MIN_YEAR.' → '.ExhibitRepository::MAX_YEAR.$here.', arrivée en '.self::ARRIVAL_YEAR.'.',
                $width,
            );
        }

        $currentEra = self::eraOf($year);
        $band = '';
        $brackets = '';

        foreach (self::ERA_STARTS as $era => $start) {
            $end = self::eraEnd($era);
            $band .= self::bandSegment($canvas, $era, $start, $end, $year);
            $brackets .= self::bracket($canvas, $era, $end - $start + 1, $era === $currentEra);
        }

        $labelledWidth = Canvas::width($band) + 2 * self::LABEL_WIDTH;

        if ($width < $labelledWidth) {
            return [$canvas->fit($band, $width), $canvas->fit($brackets, $width)];
        }

        $lines = [
            $canvas->style((string) ExhibitRepository::MIN_YEAR, 'dim').' '.$band.' '.$canvas->style((string) ExhibitRepository::MAX_YEAR, 'dim'),
            str_repeat(' ', self::LABEL_WIDTH).$brackets.str_repeat(' ', self::LABEL_WIDTH),
        ];

        $legendLines = self::legend($canvas, $year, $currentEra);
        $legendWidth = max(Canvas::width($legendLines[0]), Canvas::width($legendLines[1]));

        if (! $legend || $labelledWidth + self::LEGEND_GAP + $legendWidth > $width) {
            return $lines;
        }

        $gap = str_repeat(' ', self::LEGEND_GAP);

        return [
            $lines[0].$gap.$canvas->pad($legendLines[0], $legendWidth),
            $lines[1].$gap.$canvas->pad($legendLines[1], $legendWidth),
        ];
    }

    /**
     * Numéro de l'époque d'une année (1 à 4), `null` hors du musée.
     */
    public static function eraOf(int $year): ?int
    {
        if ($year < ExhibitRepository::MIN_YEAR || $year > ExhibitRepository::MAX_YEAR) {
            return null;
        }

        $currentEra = 1;

        foreach (self::ERA_STARTS as $era => $start) {
            if ($year >= $start) {
                $currentEra = $era;
            }
        }

        return $currentEra;
    }

    private static function eraEnd(int $era): int
    {
        return (self::ERA_STARTS[$era + 1] ?? ExhibitRepository::MAX_YEAR + 1) - 1;
    }

    /**
     * Les cases d'une époque, d'un seul tenant, interrompues seulement par les marqueurs.
     */
    private static function bandSegment(Canvas $canvas, int $era, int $start, int $end, int $year): string
    {
        $base = "fg:era{$era}-on bg:era{$era}";
        $segment = '';
        $run = '';

        for ($cellYear = $start; $cellYear <= $end; $cellYear++) {
            $marker = match (true) {
                $cellYear === $year => self::currentMarker($canvas, $era),
                $cellYear === self::ARRIVAL_YEAR => self::arrivalMarker($canvas),
                default => null,
            };

            if ($marker === null) {
                $run .= '═';

                continue;
            }

            $segment .= $canvas->style($run, $base).$marker;
            $run = '';
        }

        return $segment.$canvas->style($run, $base);
    }

    /**
     * Accolade d'une époque : « └── 2 ───┘ », ou « ╚══ 1 ═══╝ » pour l'époque courante.
     */
    private static function bracket(Canvas $canvas, int $era, int $length, bool $isCurrent): string
    {
        [$left, $line, $right, $edgeStyle] = $isCurrent ? ['╚', '═', '╝', 'bold'] : ['└', '─', '┘', 'dim'];
        $dashes = max(0, $length - 5);
        $before = intdiv($dashes, 2);

        return $canvas->style($left.str_repeat($line, $before), $edgeStyle)
            .$canvas->style(" {$era} ", "bold fg:era{$era}-on bg:era{$era}")
            .$canvas->style(str_repeat($line, $dashes - $before).$right, $edgeStyle);
    }

    /**
     * @return array{string, string}
     */
    private static function legend(Canvas $canvas, int $year, ?int $currentEra): array
    {
        $arrival = self::arrivalMarker($canvas).' arrivée en '.self::ARRIVAL_YEAR;

        if ($currentEra === null) {
            return [$arrival, ''];
        }

        $here = self::currentMarker($canvas, $currentEra).' vous êtes en '.$canvas->bold((string) $year);

        return [$here, $year === self::ARRIVAL_YEAR ? "  point d'arrivée" : $arrival];
    }

    private static function currentMarker(Canvas $canvas, int $era): string
    {
        return $canvas->style('●', "bold fg:era{$era}-accent2 bg:era{$era}");
    }

    private static function arrivalMarker(Canvas $canvas): string
    {
        $era = self::eraOf(self::ARRIVAL_YEAR);

        return $canvas->style('♦', "bold fg:era{$era}-on bg:era{$era}");
    }
}
