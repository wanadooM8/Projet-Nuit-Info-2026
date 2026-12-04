<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;

/**
 * L'année en grands chiffres : police maison sur 3 lignes en demi-blocs (glyphes WGL4 ▀ ▄ █),
 * 3 colonnes par chiffre et une colonne d'espace entre deux signes. Sert pour l'année d'une salle,
 * l'année d'arrivée du voyage et le statut des pages d'erreur.
 *
 * `BigDigits::render($canvas, '2012')` (15 colonnes) :
 *
 *     ▀▀█ █▀█ ▄█  ▀▀█
 *     █▀▀ █ █  █  █▀▀
 *     ▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀
 *
 * `BigDigits::render($canvas, '2006 → 2046')` (41 colonnes) :
 *
 *     ▀▀█ █▀█ █▀█ █▀▀     ▀▄    ▀▀█ █▀█ █ █ █▀▀
 *     █▀▀ █ █ █ █ █▀█   ▀▀▀█▀   █▀▀ █ █ ▀▀█ █▀█
 *     ▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀     ▀     ▀▀▀ ▀▀▀   ▀ ▀▀▀
 *
 * Signes connus : 0 à 9, espace, `·` et `→` ; tout autre signe compte comme une espace.
 * Une couleur d'époque se pose avec fond ET texte (`'bold fg:era2-on bg:era2'`) : on ne connaît
 * jamais la couleur du fond du terminal. Avec `$padding`, le fond déborde autour des chiffres
 * (effet afficheur).
 */
final class BigDigits
{
    public const HEIGHT = 3;

    /**
     * Dessin de chaque signe, ligne par ligne (même largeur sur les 3 lignes) ; PHP range les
     * chiffres sous des clés entières.
     *
     * @var array<int|string, array{string, string, string}>
     */
    private const GLYPHS = [
        '0' => ['█▀█', '█ █', '▀▀▀'],
        '1' => ['▄█ ', ' █ ', '▀▀▀'],
        '2' => ['▀▀█', '█▀▀', '▀▀▀'],
        '3' => ['▀▀█', ' ▀█', '▀▀▀'],
        '4' => ['█ █', '▀▀█', '  ▀'],
        '5' => ['█▀▀', '▀▀█', '▀▀▀'],
        '6' => ['█▀▀', '█▀█', '▀▀▀'],
        '7' => ['▀▀█', '  █', '  ▀'],
        '8' => ['█▀█', '█▀█', '▀▀▀'],
        '9' => ['█▀█', '▀▀█', '▀▀▀'],
        ' ' => [' ', ' ', ' '],
        '·' => [' ', '▀', ' '],
        '→' => ['  ▀▄ ', '▀▀▀█▀', '  ▀  '],
    ];

    /**
     * Les 3 lignes du texte en grands chiffres, toutes de la même largeur visible.
     *
     * @return list<string>
     */
    public static function render(Canvas $canvas, string $text, string $style = '', int $padding = 0): array
    {
        if ($canvas->simple) {
            return [$canvas->style($text, $style === '' ? 'bold' : $style)];
        }

        $rows = ['', '', ''];

        foreach (self::glyphs($text) as $index => $glyph) {
            foreach ($glyph as $row => $part) {
                $rows[$row] .= ($index === 0 ? '' : ' ').$part;
            }
        }

        $margin = str_repeat(' ', max(0, $padding));

        return array_map(
            static fn (string $row): string => $canvas->style($margin.$row.$margin, $style),
            $rows,
        );
    }

    /**
     * Largeur visible du texte en grands chiffres (sans marge) : « 2012 » = 15, « 404 » = 11.
     */
    public static function width(string $text): int
    {
        $glyphs = self::glyphs($text);

        if ($glyphs === []) {
            return 0;
        }

        return array_sum(array_map(static fn (array $glyph): int => Canvas::width($glyph[0]), $glyphs))
            + count($glyphs) - 1;
    }

    /**
     * @return list<array{string, string, string}>
     */
    private static function glyphs(string $text): array
    {
        return array_map(
            static fn (string $character): array => self::GLYPHS[$character] ?? self::GLYPHS[' '],
            mb_str_split($text, 1, 'UTF-8'),
        );
    }
}
