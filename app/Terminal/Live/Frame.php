<?php

namespace App\Terminal\Live;

use App\Terminal\Canvas;
use App\Terminal\Ui\Band;

/**
 * Le cadre commun des images live (`curl …/go | sh`) : chaque image a la même structure, ce qui donne
 * l'impression d'une vraie application.
 *
 * ```text
 *  LE MUSÉE DES RÉUSSITES  ⌂ » Plan » 2026                  ● ● ○ ○   3 visiteurs
 * ──────────────────────────────────────────────────────────────────────────────
 *  [1 Objet]  2 Histoire  3 Kairo  4 Le saviez-vous ?
 *
 *    … contenu (hauteur = lignes − 6, coupé proprement s'il est trop long) …
 *
 * ──────────────────────────────────────────────────────────────────────────────
 *  ← 2025   → 2027   m plan   ? aide   q quitter
 * ```
 *
 * L'image commence par `ESC[H ESC[2J` (seul endroit du projet où le serveur déplace le curseur : ces
 * réponses ne sont jamais lues en copie enregistrée) et fait **exactement** `$lines` lignes d'au plus
 * `$cols` colonnes, sans saut de ligne final (le terminal ne défile pas). La barre du bas vient du même
 * `KeyMap` que l'en-tête `X-Musee-Keys`.
 */
final class Frame
{
    public const MIN_COLS = 80;

    public const MAX_COLS = 120;

    public const MIN_LINES = 24;

    public const MAX_LINES = 60;

    /** En-tête, trait, onglets, blanc… trait, touches. */
    public const CHROME_LINES = 6;

    /** Retour en haut à gauche puis effacement : début de chaque image. */
    public const CLEAR = "\e[H\e[2J";

    /**
     * @param  list<string>  $breadcrumb  fil d'Ariane après ⌂ (`['Plan', '2026']`)
     * @param  list<string>  $content  lignes déjà mises en forme (couleurs permises)
     * @param  int|null  $era  époque courante (1 à 4) pour le cadran, `null` pour ne pas l'afficher
     */
    public static function render(
        Canvas $canvas,
        int $cols,
        int $lines,
        array $breadcrumb,
        array $content,
        KeyMap $keys,
        ?string $tabs = null,
        ?int $era = null,
        string $presence = '',
    ): string {
        $height = max(1, $lines - self::CHROME_LINES);

        if (count($content) > $height) {
            $content = [
                ...array_slice($content, 0, $height - 1),
                $canvas->style('   … la suite ne tient pas : agrandis la fenêtre', 'dim'),
            ];
        }

        $right = trim(($era !== null ? Band::dial($era) : '').'   '.$presence);
        $title = 'LE MUSÉE DES RÉUSSITES  '.implode(' » ', ['⌂', ...$breadcrumb]);
        $rule = $canvas->style(str_repeat('─', $cols), 'dim');

        $rows = [
            Band::plain($canvas, $title, $right, 'ink', 'cream', $cols)[0],
            $rule,
            $tabs ?? '',
            '',
            ...$content,
            ...array_fill(0, $height - count($content), ''),
            $rule,
            $keys->bar($canvas),
        ];

        $last = count($rows) - 1;

        foreach ($rows as $index => $row) {
            $rows[$index] = $canvas->fit(Canvas::sanitize($row), $index === $last ? $cols - 1 : $cols);
        }

        return self::CLEAR.implode("\n", $rows);
    }
}
