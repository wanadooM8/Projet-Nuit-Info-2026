<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;

/**
 * Deux blocs de lignes côte à côte, alignés en haut (vitrine-podium à gauche, plaque à droite ;
 * Kairo à gauche, sa bulle à droite…).
 *
 * La colonne de gauche fait `$leftWidth` colonnes, puis la gouttière, puis la droite jusqu'à
 * `$width`. Les largeurs sont visibles : les séquences ANSI des blocs sont gardées intactes et les
 * espaces de tête conservés ; une ligne trop large pour sa colonne est rognée (sans ses styles).
 * Chaque ligne renvoyée fait exactement `$width` colonnes visibles.
 *
 * Exemple, `Columns::pair($canvas, ['  ▄▄▄', ' █ █ █'], ['2012', 'CRISPR-Cas9', 'objet réel'], 10, 2, 30)` :
 *
 * ```text
 *   ▄▄▄       2012
 *  █ █ █      CRISPR-Cas9
 *             objet réel
 * ```
 *
 * En `?simple` : le bloc de gauche puis celui de droite, l'un sous l'autre, sans lignes vides.
 */
final class Columns
{
    /**
     * @param  list<string>  $left
     * @param  list<string>  $right
     * @return list<string>
     */
    public static function pair(
        Canvas $canvas,
        array $left,
        array $right,
        int $leftWidth,
        int $gutter = 2,
        int $width = Canvas::WIDTH,
    ): array {
        if ($canvas->simple) {
            return array_values(array_filter(
                [...$left, ...$right],
                fn (string $line): bool => trim(Canvas::stripAnsi($line)) !== '',
            ));
        }

        $leftWidth = max(0, min($leftWidth, $width));
        $gutter = max(0, min($gutter, $width - $leftWidth));
        $rightWidth = $width - $leftWidth - $gutter;
        $lines = [];

        for ($row = 0; $row < max(count($left), count($right)); $row++) {
            $lines[] = $canvas->pad($left[$row] ?? '', $leftWidth)
                .str_repeat(' ', $gutter)
                .$canvas->pad($right[$row] ?? '', $rightWidth);
        }

        return $lines;
    }
}
