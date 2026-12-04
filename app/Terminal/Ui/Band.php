<?php

namespace App\Terminal\Ui;

use App\Museum\Era;
use App\Terminal\Canvas;

/**
 * Bandeau pleine largeur : un texte à gauche, un texte à droite (design.md § 6.1 et § 6.2).
 *
 * Avec couleurs, une seule ligne au fond coloré (jetons de `App\Terminal\Theme`, fond ET texte
 * explicites : on ne suppose jamais la couleur du terminal). Sans couleurs, la même ligne
 * soulignée d'un trait `▀` pour rester lisible comme un bandeau. Chaque ligne fait exactement
 * `$width` colonnes visibles. Les textes reçus sont nus : leurs séquences ANSI sont retirées.
 *
 * Exemple, `Band::era($canvas, $era, '2012 · objet réel')` sans couleurs :
 *
 * ```text
 *  ÉPOQUE 1 · L'écran partout · 2006–2015              ● ○ ○ ○  2012 · objet réel
 * ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 * ```
 *
 * Avec couleurs : la première ligne seule, en `bold fg:era1-on bg:era1`. En `?simple` (lecteurs d'écran),
 * un titre souligné de `=` : `ÉPOQUE 1 sur 4 · L'écran partout · 2006–2015 · 2012 · objet réel`.
 */
final class Band
{
    /** Nombre d'époques du musée (SPEC.md § 4) : les quarts du cadran. */
    private const ERA_COUNT = 4;

    /** Écart minimal entre le texte de gauche et celui de droite. */
    private const GAP = 2;

    /**
     * L'étiquette d'époque : `ÉPOQUE n · nom · années` à gauche, le cadran des époques
     * (`○ ○ ● ○`, l'époque courante pleine) puis `$right` à droite, aux couleurs de l'époque.
     *
     * Si la ligne est trop étroite, la gauche perd d'abord les années, puis le nom.
     *
     * @return list<string>
     */
    public static function era(Canvas $canvas, Era $era, string $right = '', int $width = Canvas::WIDTH): array
    {
        if ($canvas->simple) {
            $right = Canvas::stripAnsi($right);

            return $canvas->heading(
                "ÉPOQUE {$era->id} sur ".self::ERA_COUNT." · {$era->name} · {$era->startYear}–{$era->endYear}"
                .($right === '' ? '' : ' · '.$right),
            );
        }

        $dial = self::dial($era->id);
        $right = Canvas::stripAnsi($right);
        $rightText = $right === '' ? $dial : $dial.'  '.$right;

        $candidates = [
            "ÉPOQUE {$era->id} · {$era->name} · {$era->startYear}–{$era->endYear}",
            "ÉPOQUE {$era->id} · {$era->name}",
            "ÉPOQUE {$era->id}",
        ];

        $left = end($candidates);

        foreach ($candidates as $candidate) {
            if (self::fits($candidate, $rightText, $width)) {
                $left = $candidate;

                break;
            }
        }

        return self::band($canvas, $left, $rightText, "bold fg:era{$era->id}-on bg:era{$era->id}", $width);
    }

    /**
     * Un bandeau quelconque (accueil, plan, vote, prise de contrôle) : `$background` et
     * `$foreground` sont des jetons de `App\Terminal\Theme` (`ink`, `cream`, `alert`, `era2`…).
     *
     * ```php
     * Band::plain($canvas, 'LE MUSÉE DES RÉUSSITES', '2006 → 2046', 'ink', 'cream');
     * Band::plain($canvas, 'KAIRO A PRIS LE CONTRÔLE', '2046', 'alert', 'cream');
     * ```
     *
     * @return list<string>
     */
    public static function plain(
        Canvas $canvas,
        string $left,
        string $right = '',
        string $background = 'ink',
        string $foreground = 'cream',
        int $width = Canvas::WIDTH,
    ): array {
        if ($canvas->simple) {
            $right = Canvas::stripAnsi($right);

            return $canvas->heading(Canvas::stripAnsi($left).($right === '' ? '' : ' · '.$right));
        }

        return self::band(
            $canvas,
            Canvas::stripAnsi($left),
            Canvas::stripAnsi($right),
            "bold fg:{$foreground} bg:{$background}",
            $width,
        );
    }

    /**
     * Le cadran des époques en texte : `● ○ ○ ○` pour l'époque 1, `○ ○ ○ ●` pour l'époque 4.
     */
    public static function dial(int $currentEra): string
    {
        $quarters = [];

        for ($era = 1; $era <= self::ERA_COUNT; $era++) {
            $quarters[] = $era === $currentEra ? '●' : '○';
        }

        return implode(' ', $quarters);
    }

    /**
     * @return list<string>
     */
    private static function band(Canvas $canvas, string $left, string $right, string $styles, int $width): array
    {
        $inner = max(1, $width - 2);
        $rightWidth = Canvas::width($right);

        if ($rightWidth > $inner) {
            $right = $canvas->fit($right, $inner);
            $rightWidth = Canvas::width($right);
        }

        $leftRoom = $right === '' ? $inner : $inner - $rightWidth - self::GAP;
        $left = $leftRoom > 0 ? $canvas->fit($left, $leftRoom) : '';
        $spaces = max(0, $inner - Canvas::width($left) - $rightWidth);
        $text = ' '.$left.str_repeat(' ', $spaces).$right.' ';

        if ($canvas->colors) {
            return [$canvas->style($text, $styles)];
        }

        return [$text, $canvas->rule('▀', $width)];
    }

    private static function fits(string $left, string $right, int $width): bool
    {
        return Canvas::width($left) + self::GAP + Canvas::width($right) <= $width - 2;
    }
}
