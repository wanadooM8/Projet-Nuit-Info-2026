<?php

namespace App\Terminal\Effects;

use App\Terminal\Canvas;

/**
 * Corruption progressive du texte en terminal selon la malice de Kairo (TRM-06).
 *
 * Préserve les séquences ANSI et la largeur en colonnes tout en gardant le texte lisible.
 */
final class TextGlitch
{
    /** @var array<string, string> */
    private const GLYPHS = [
        'a' => '@',
        'e' => '3',
        'i' => '1',
        'o' => '0',
        's' => '$',
        't' => '+',
        'A' => '4',
        'E' => '€',
        'O' => '0',
        'S' => '5',
    ];

    public static function corrupt(string $text, int $malice, int $seed = 0): string
    {
        if ($malice < 4 || $text === '') {
            return $text;
        }

        $parts = preg_split('/(\e\[[0-9;]*m)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $text;
        }

        $rate = $malice >= 5 ? 7 : 15;
        $out = '';
        $position = $seed;

        foreach ($parts as $part) {
            if (str_starts_with($part, "\e[")) {
                $out .= $part;

                continue;
            }

            $chars = mb_str_split($part, 1, 'UTF-8');

            foreach ($chars as $char) {
                $position++;

                if (isset(self::GLYPHS[$char]) && (($position * 31 + $malice * 17) % $rate === 0)) {
                    $out .= self::GLYPHS[$char];
                } else {
                    $out .= $char;
                }
            }
        }

        return $out;
    }

    /**
     * Bandeau affiché lorsque Kairo prend le contrôle du terminal en 2046 (malice 5).
     *
     * @return list<string>
     */
    public static function takeoverBanner(Canvas $canvas): array
    {
        return $canvas->box([
            $canvas->center($canvas->style('KAIRO · PRISE DE CONTRÔLE DU TERMINAL', 'bold red')),
            $canvas->center($canvas->style('Plus de guide aimable. Ici, c\'est moi.', 'red')),
        ], '2046 · SYSTÈME');
    }
}
