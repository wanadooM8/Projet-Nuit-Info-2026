<?php

namespace App\Terminal\Live;

use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use App\Terminal\Ui\BigDigits;

/**
 * Transition live entre deux années (spec live § 6) : un rideau aux couleurs de l'époque d'arrivée
 * balaie l'écran pendant que le compteur passe d'une année à l'autre. Plus Kairo est malicieux, plus le
 * rideau se casse (`TextGlitch`, malice ≥ 4) et se couvre de parasites. 4 images en ≈ 0,7 s (≤ 3 s au total,
 * pas de flash plein écran) ; aucune avec `X-Musee-Calme`.
 */
final class Transition
{
    /** Pause entre deux images. */
    public const FRAME_DELAY_US = 180_000;

    public const FRAME_COUNT = 4;

    private const DEBRIS = ['░', '▒', '▓', '·'];

    /**
     * Images complètes (chacune commence par `Frame::CLEAR` et fait exactement `$lines` lignes).
     *
     * @return list<string>
     */
    public static function frames(Canvas $canvas, int $cols, int $lines, int $from, int $to, int $era, int $malice): array
    {
        $frames = [];
        $curtainStyle = $malice >= 4 ? 'fg:cream bg:alert' : "fg:era{$era}-accent bg:era{$era}";

        for ($step = 1; $step <= self::FRAME_COUNT; $step++) {
            $year = $step <= intdiv(self::FRAME_COUNT, 2) ? $from : $to;
            $digits = BigDigits::render($canvas, (string) $year, $step === self::FRAME_COUNT ? "bold fg:era{$era}-on bg:era{$era}" : 'bold', 1);
            $curtain = TextGlitch::corrupt(str_repeat('▓', intdiv($cols * $step, self::FRAME_COUNT)), $malice, $to * 10 + $step);
            $rows = array_fill(0, $lines, '');
            $top = max(0, intdiv($lines - count($digits), 2) - 2);

            foreach ($digits as $index => $digitLine) {
                $rows[$top + $index] = $canvas->center($digitLine, $cols);
            }

            $rows[$top + count($digits) + 1] = $canvas->style($curtain, $curtainStyle);
            $rows[$top + count($digits) + 3] = $canvas->center($canvas->style(($to > $from ? '→ ' : '← ').$to, 'dim'), $cols);

            if ($malice >= 2) {
                $rows = self::noise($rows, $cols, $malice * 4, $to * 100 + $step);
            }

            $last = count($rows) - 1;

            foreach ($rows as $index => $row) {
                $rows[$index] = $canvas->fit(Canvas::sanitize($row), $index === $last ? $cols - 1 : $cols);
            }

            $frames[] = Frame::CLEAR.implode("\n", $rows);
        }

        return $frames;
    }

    /**
     * Parasites sur les lignes vides : la salle « grésille » à partir de la malice 2 (design.md § 5).
     *
     * @param  array<int, string>  $rows
     * @return array<int, string>
     */
    private static function noise(array $rows, int $cols, int $count, int $seed): array
    {
        for ($index = 0; $index < $count; $index++) {
            $hash = crc32($seed.':'.$index);
            $row = $hash % count($rows);

            if ($rows[$row] !== '') {
                continue;
            }

            $rows[$row] = str_repeat(' ', intdiv($hash, 7) % max(1, $cols - 2)).self::DEBRIS[intdiv($hash, 3) % count(self::DEBRIS)];
        }

        return $rows;
    }
}
