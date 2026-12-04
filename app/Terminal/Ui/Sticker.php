<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;

/**
 * Cadre « sticker » du site (design.md § 6) : coins droits, titre dans le trait du haut,
 * fond crème et texte encre, et **l'ombre dure décalée sans flou**.
 *
 * L'ombre : une colonne `█` à droite, décalée d'une ligne vers le bas, et une ligne `▀` dessous,
 * décalée d'une colonne vers la droite, en `fg:ink` (`░` sans couleurs). `$width` compte l'ombre :
 * chaque ligne renvoyée fait exactement `$width` colonnes visibles, le cadre en fait `$width - 1`.
 *
 * Exemple, `Sticker::text($canvas, 'Bienvenue au musée !', 'Kairo', 32)` sans couleurs :
 *
 * ```text
 * ┌─ Kairo ─────────────────────┐
 * │ Bienvenue au musée !        │░
 * └─────────────────────────────┘░
 *  ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
 * ```
 *
 * Avec couleurs, le cadre et son contenu sont en `bg:cream fg:ink` (les styles du contenu sont
 * gardés, le fond crème est rétabli après chacun) et l'ombre devient `█` / `▀` en `fg:ink`.
 * En `?simple` : le titre souligné de `-`, puis le contenu, sans cadre ni ombre.
 */
final class Sticker
{
    private const SURFACE = 'bg:cream fg:ink';

    private const SHADOW = 'fg:ink';

    /** Caractère réservé (zone privée d'Unicode) pour isoler la séquence d'ouverture d'un style. */
    private const PROBE = "\u{E000}";

    /**
     * Sticker autour d'un texte renvoyé à la ligne ; chaque entrée d'une liste est un paragraphe
     * (une entrée vide laisse une ligne blanche).
     *
     * @param  string|list<string>  $content
     * @return list<string>
     */
    public static function text(Canvas $canvas, string|array $content, ?string $title = null, int $width = Canvas::WIDTH): array
    {
        $inner = $canvas->simple ? $width : self::innerWidth($width);
        $body = [];

        foreach (is_string($content) ? [$content] : $content as $paragraph) {
            array_push($body, ...$canvas->wrap($paragraph, $inner));
        }

        return self::lines($canvas, $body, $title, $width);
    }

    /**
     * Sticker autour de lignes déjà prêtes (dessins, colonnes) : espaces de tête gardés,
     * lignes trop larges rognées. Largeur utile : `$width - 5` colonnes.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    public static function lines(Canvas $canvas, array $lines, ?string $title = null, int $width = Canvas::WIDTH): array
    {
        if ($canvas->simple) {
            return [...($title === null || $title === '' ? [] : $canvas->heading($title, '-')), ...$lines];
        }

        $frameWidth = self::innerWidth($width) + 4;
        $inner = $frameWidth - 4;
        $frame = [self::top($canvas, $title, $frameWidth)];

        foreach ($lines as $line) {
            $frame[] = '│ '.$canvas->pad($line, $inner).' │';
        }

        $frame[] = '└'.str_repeat('─', $frameWidth - 2).'┘';

        $column = $canvas->style($canvas->colors ? '█' : '░', self::SHADOW);
        $output = [];

        foreach ($frame as $index => $frameLine) {
            $output[] = self::paint($canvas, $frameLine, self::SURFACE).($index === 0 ? ' ' : $column);
        }

        $output[] = ' '.$canvas->style($canvas->rule($canvas->colors ? '▀' : '░', $frameWidth), self::SHADOW);

        return $output;
    }

    /**
     * Largeur utile du contenu pour un sticker de `$width` colonnes (ombre comprise).
     */
    public static function innerWidth(int $width = Canvas::WIDTH): int
    {
        return max(1, $width - 5);
    }

    private static function top(Canvas $canvas, ?string $title, int $frameWidth): string
    {
        if ($title === null || $title === '') {
            return '┌'.str_repeat('─', $frameWidth - 2).'┐';
        }

        $label = $canvas->fit(Canvas::stripAnsi($title), max(1, $frameWidth - 6));
        $dashes = max(0, $frameWidth - 5 - Canvas::width($label));

        return '┌─ '.$canvas->bold($label).' '.str_repeat('─', $dashes).'┐';
    }

    /**
     * Applique un style de fond à une ligne qui contient déjà des styles : le fond est rétabli
     * après chaque remise à zéro (`ESC[0m`) du contenu.
     */
    private static function paint(Canvas $canvas, string $line, string $styles): string
    {
        $probe = $canvas->style(self::PROBE, $styles);

        if ($probe === self::PROBE) {
            return $line;
        }

        [$open, $close] = explode(self::PROBE, $probe, 2);

        return $open.str_replace(["\e[0m", "\e[m"], "\e[0m".$open, $line).$close;
    }
}
