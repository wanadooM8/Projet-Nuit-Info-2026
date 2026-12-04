<?php

namespace App\Terminal\Effects;

use App\Terminal\Canvas;
use App\Terminal\Ui\Band;

/**
 * Glitch du **décor** en terminal quand Kairo prend la main (malice ≥ 4, design.md § 5 et § 12) :
 * les traits des cadres et les murs se cassent en `▓▒░`, jamais les lettres, pour que le texte reste
 * lisible (et bien lu par les lecteurs d'écran). Les séquences SGR et la largeur en colonnes sont
 * préservées ; même graine, même sortie.
 */
final class TextGlitch
{
    /** Glyphes de décor que la malice peut casser. */
    private const DECOR = ['─', '│', '┌', '┐', '└', '┘', '├', '┤', '┬', '┴', '┼', '═', '║', '╔', '╗', '╚', '╝', '╠', '╣',
        '╦', '╩', '╬', '▀', '▄', '█', '▌', '▐', '░', '▒', '▓', '■', '▬'];

    /** Débris qui remplacent un glyphe de décor cassé. */
    private const DEBRIS = ['▓', '▒', '░', ' '];

    public static function corrupt(string $text, int $malice, int $seed = 0): string
    {
        if ($malice < 4 || $text === '') {
            return $text;
        }

        $parts = preg_split('/(\e\[[0-9;]*m)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $text;
        }

        $rate = $malice >= 5 ? 3 : 5;
        $out = '';
        $position = 0;

        foreach ($parts as $part) {
            if (str_starts_with($part, "\e[")) {
                $out .= $part;

                continue;
            }

            foreach (mb_str_split($part, 1, 'UTF-8') as $char) {
                if (! in_array($char, self::DECOR, true)) {
                    $out .= $char;

                    continue;
                }

                $noise = crc32($seed.':'.$position++);
                $out .= $noise % $rate === 0 ? self::DEBRIS[intdiv($noise, $rate) % count(self::DEBRIS)] : $char;
            }
        }

        return $out;
    }

    /**
     * Bandeau inversé de 2046 (malice 5) : la machine parle, au rouge du terminal (`alert`).
     *
     * @return list<string>
     */
    public static function takeoverBanner(Canvas $canvas): array
    {
        return Band::plain($canvas, 'KAIRO A PRIS LE TERMINAL', '2046 · malice 5/5', 'alert', 'cream');
    }
}
