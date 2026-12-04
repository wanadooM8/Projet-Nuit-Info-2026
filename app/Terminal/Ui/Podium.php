<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;

/**
 * Vitrine-podium d'une salle en terminal (design.md § 3.3 et § 5) : le dessin `ascii` de la fiche,
 * centré, posé sur le podium de son époque, en demi-blocs aux couleurs des jetons `eraN-pod-top`,
 * `eraN-pod-body`, `eraN-accent` et `eraN-accent2` de `App\Terminal\Theme` :
 *
 * - époque 1 : table ronde en bois, pied tonneau cerclé ;
 * - époque 2 : socle hexagonal sombre, liseré néon cyan, base néon rose ;
 * - époque 3 : gros pot en terre cuite entouré de petites plantes ♣ ;
 * - époque 4 : coupe blanche flottante cerclée d'or, un peu de lierre, ombre ░ au sol.
 *
 * Le dessin garde la couleur par défaut du terminal (lisible sur fond clair comme sombre) et ses
 * espaces de tête ; « < » y devient « ‹ » (aucun « < » dans une réponse terminal, SPEC.md § 9.4) et il
 * passe par `Canvas::sanitize()` avant d'être mesuré : l'alignement tient après le filet de glyphes.
 * Fiche sans dessin : petite vitrine avec l'année. Chaque ligne renvoyée fait exactement `$width`
 * colonnes visibles, avec ou sans couleurs ; sans couleurs, chaque podium reste reconnaissable.
 *
 * Exemple : `Podium::render($canvas, 1, $exhibit->ascii)` pour 2012, sans couleurs (34 colonnes,
 * espaces de fin compris), puis les podiums des époques 2, 3 et 4 :
 *
 *                 ╲  ╱  ciseaux
 *                  ╳    CRISPR
 *                 ╱  ╲
 *                ═══╬═══  ADN
 *                A─T  G─C
 *         ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄
 *        ▐██████████████████████████▌
 *         ▀▀▀▀▀▀▀▀▀▀██████▀▀▀▀▀▀▀▀▀▀
 *                  ▐▓▓▓▓▓▓▌
 *                  ████████
 *                  ▐▓▓▓▓▓▓▌
 *
 *          ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄          ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄
 *        ◄██████████████████████████►        ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 *          ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀           ▐██████████████████████▌
 *          ▓▓▓██████████████████▓▓▓       ♣   ██████████████████████   ♣
 *          ▓▓▓██████████████████▓▓▓      ♣ ♣  ▐████████████████████▌  ♣ ♣
 *         ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀     ♣♣♣   ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀   ♣♣♣
 *
 *       ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄
 *      ♣▀████████████████████████████▀
 *       ♣ ▀████████████████████████▀  ♣
 *          ♣  ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 *
 *            ░░░░░░░░░░░░░░░░░░░░
 */
final class Podium
{
    /**
     * Largeur par défaut : les dessins des fiches font au plus 29 colonnes.
     */
    public const WIDTH = 34;

    /**
     * Hauteur maximale du podium seul, sous le dessin.
     */
    public const HEIGHT = 6;

    /**
     * @param  int  $era  époque 1 à 4 (bornée)
     * @param  list<string>  $art  dessin `ascii` de la fiche (≤ 10 lignes de ≤ 40 colonnes)
     * @param  int|null  $year  année affichée dans la vitrine quand la fiche n'a pas de dessin
     * @return list<string> dessin puis podium, chaque ligne à `$width` colonnes visibles
     */
    public static function render(Canvas $canvas, int $era, array $art, int $width = self::WIDTH, ?int $year = null): array
    {
        if ($canvas->simple) {
            return [];
        }

        $width = max(16, $width);

        if ($art === []) {
            $art = self::vitrine($year);
        }

        $lines = self::art($canvas, $art, $width);

        $rows = match (max(1, min(4, $era))) {
            1 => self::table($width),
            2 => self::hexagon($width),
            3 => self::pot($width),
            default => self::cup($width),
        };

        foreach ($rows as $segments) {
            $lines[] = self::line($canvas, $width, $segments);
        }

        return $lines;
    }

    /**
     * Petite vitrine avec l'année, pour une fiche sans dessin.
     *
     * @return list<string>
     */
    public static function vitrine(?int $year): array
    {
        $label = $year === null ? '····' : (string) $year;
        $inner = str_repeat('─', mb_strwidth($label, 'UTF-8') + 4);

        return [
            '┌'.$inner.'┐',
            '│'.str_repeat(' ', mb_strwidth($label, 'UTF-8') + 4).'│',
            '│  '.$label.'  │',
            '└'.$inner.'┘',
        ];
    }

    /**
     * Le dessin centré d'un bloc, glyphes sûrs : l'écart entre les lignes (leurs espaces de tête) est conservé.
     *
     * @param  list<string>  $art
     * @return list<string>
     */
    private static function art(Canvas $canvas, array $art, int $width): array
    {
        $art = array_map(
            static fn (string $line): string => rtrim(Canvas::sanitize(str_replace('<', '‹', $line))),
            $art,
        );

        $artWidth = 0;

        foreach ($art as $line) {
            $artWidth = max($artWidth, Canvas::width($line));
        }

        $margin = str_repeat(' ', max(0, intdiv($width - $artWidth, 2)));

        return array_map(
            static fn (string $line): string => $canvas->pad($margin.$line, $width),
            $art,
        );
    }

    /**
     * Époque 1 : table ronde en bois (plateau vu de dessus, chant plus sombre), pied tonneau cerclé.
     *
     * @return list<list<array{int, string, string}>>
     */
    private static function table(int $width): array
    {
        $plate = self::size($width, $width - 8);
        $leg = self::size($width, 8);
        $edge = str_repeat('▀', intdiv($plate - ($leg - 2), 2));

        return [
            [self::centered($width, str_repeat('▄', $plate), 'fg:era1-pod-top')],
            [self::centered($width, '▐'.str_repeat('█', $plate).'▌', 'fg:era1-pod-top')],
            [self::centered($width, $edge.str_repeat('█', $leg - 2).$edge, 'fg:era1-pod-body')],
            [self::centered($width, '▐'.str_repeat('▓', $leg - 2).'▌', 'fg:era1-pod-body')],
            [self::centered($width, str_repeat('█', $leg), 'fg:era1-pod-top')],
            [self::centered($width, '▐'.str_repeat('▓', $leg - 2).'▌', 'fg:era1-pod-body')],
        ];
    }

    /**
     * Époque 2 : socle hexagonal sombre (dessus en pointe, faces latérales), liseré néon cyan,
     * base néon rose.
     *
     * @return list<list<array{int, string, string}>>
     */
    private static function hexagon(int $width): array
    {
        $middle = self::size($width, $width - 6);
        $face = $middle - 4;
        $side = 3;

        return [
            [self::centered($width, str_repeat('▄', $face), 'fg:era2-pod-top')],
            [self::centered($width, '◄'.str_repeat('█', $middle - 2).'►', 'fg:era2-pod-top')],
            [self::centered($width, str_repeat('▀', $face), 'fg:era2-accent bg:era2-pod-body')],
            self::facets($width, $face, $side),
            self::facets($width, $face, $side),
            [self::centered($width, str_repeat('▀', $face + 2), 'fg:era2-accent2')],
        ];
    }

    /**
     * Faces de l'hexagone : deux faces latérales ombrées autour de la face avant.
     *
     * @return list<array{int, string, string}>
     */
    private static function facets(int $width, int $face, int $side): array
    {
        $start = intdiv($width - $face, 2);

        return [
            [$start, str_repeat('▓', $side), 'fg:era2-pod-top bg:era2-pod-body'],
            [$start + $side, str_repeat('█', $face - 2 * $side), 'fg:era2-pod-body'],
            [$start + $face - $side, str_repeat('▓', $side), 'fg:era2-pod-top bg:era2-pod-body'],
        ];
    }

    /**
     * Époque 3 : gros pot en terre cuite (bord plus clair, flancs qui se resserrent) entouré de
     * petites plantes.
     *
     * @return list<list<array{int, string, string}>>
     */
    private static function pot(int $width): array
    {
        $rim = self::size($width, $width - 8);
        $plant = max(0, intdiv($width - $rim, 2) - 3);

        return [
            [self::centered($width, str_repeat('▄', $rim), 'fg:era3-pod-top')],
            [self::centered($width, str_repeat('▀', $rim), 'fg:era3-pod-top bg:era3-pod-body')],
            [self::centered($width, '▐'.str_repeat('█', $rim - 4).'▌', 'fg:era3-pod-body')],
            self::betweenPlants($width, $plant, ' ♣ ', self::centered($width, str_repeat('█', $rim - 4), 'fg:era3-pod-body')),
            self::betweenPlants($width, $plant, '♣ ♣', self::centered($width, '▐'.str_repeat('█', $rim - 6).'▌', 'fg:era3-pod-body')),
            self::betweenPlants($width, $plant, '♣♣♣', self::centered($width, str_repeat('▀', $rim - 6), 'fg:era3-pod-body')),
        ];
    }

    /**
     * Une tranche du pot entre deux touffes de plantes symétriques.
     *
     * @param  array{int, string, string}  $pot
     * @return list<array{int, string, string}>
     */
    private static function betweenPlants(int $width, int $column, string $plants, array $pot): array
    {
        return [
            [$column, $plants, 'fg:era3-accent'],
            $pot,
            [$width - $column - Canvas::width($plants), $plants, 'fg:era3-accent'],
        ];
    }

    /**
     * Époque 4 : coupe blanche flottante cerclée d'or, lierre, ombre au sol séparée par un vide.
     *
     * @return list<list<array{int, string, string}>>
     */
    private static function cup(int $width): array
    {
        $rim = self::size($width, $width - 4);
        $rimStart = intdiv($width - $rim, 2);
        $middle = $rim - 4;
        $bottom = self::size($width, max(4, $rim - 12));
        $ivy = 'fg:era4-accent';
        $gold = 'fg:era4-accent2';

        return [
            [self::centered($width, str_repeat('▄', $rim), $gold)],
            [
                [max(0, $rimStart - 1), '♣', $ivy],
                [$rimStart, '▀', $gold],
                [$rimStart + 1, str_repeat('█', $rim - 2), 'fg:era4-pod-top'],
                [$rimStart + $rim - 1, '▀', $gold],
            ],
            [
                [$rimStart, '♣', $ivy],
                [$rimStart + 2, '▀', $gold],
                [$rimStart + 3, str_repeat('█', $middle - 2), 'fg:era4-pod-body'],
                [$rimStart + $rim - 3, '▀', $gold],
                [min($width - 1, $rimStart + $rim), '♣', $ivy],
            ],
            [
                [$rimStart + 3, '♣', $ivy],
                self::centered($width, str_repeat('▀', $bottom), $gold),
            ],
            [],
            [self::centered($width, str_repeat('░', self::size($width, $bottom + 2)), 'dim')],
        ];
    }

    /**
     * Segment centré dans la largeur.
     *
     * @return array{int, string, string}
     */
    private static function centered(int $width, string $text, string $styles): array
    {
        return [max(0, intdiv($width - Canvas::width($text), 2)), $text, $styles];
    }

    /**
     * Longueur de même parité que la largeur, pour que les formes symétriques restent centrées.
     */
    private static function size(int $width, int $length): int
    {
        $length = max(2, min($width, $length));

        return $length - (($width - $length) % 2);
    }

    /**
     * Assemble une ligne de segments `[colonne, texte, styles]` à la largeur exacte.
     *
     * @param  list<array{int, string, string}>  $segments
     */
    private static function line(Canvas $canvas, int $width, array $segments): string
    {
        usort($segments, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $line = '';
        $column = 0;

        foreach ($segments as [$start, $text, $styles]) {
            $textWidth = Canvas::width($text);

            if ($start < $column || $start + $textWidth > $width) {
                continue;
            }

            $line .= str_repeat(' ', $start - $column).$canvas->style($text, $styles);
            $column = $start + $textWidth;
        }

        return $line.str_repeat(' ', $width - $column);
    }
}
