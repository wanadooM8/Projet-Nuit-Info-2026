<?php

namespace App\Terminal;

use Illuminate\Http\Request;

/**
 * Boîte à outils des écrans terminal : texte sur 80 colonnes, cadres, tableaux et couleurs ANSI.
 *
 * Les largeurs sont des largeurs **visibles** : les séquences ANSI ne comptent pas et les caractères
 * larges (emoji, idéogrammes) comptent pour deux colonnes. `render()` garantit qu'aucune ligne ne
 * dépasse 80 colonnes et passe chaque ligne au filet de `sanitize()` (design.md § 12) : seulement des
 * séquences SGR, et des glyphes ASCII, Latin-1, Latin étendu A ou WGL4.
 */
final class Canvas
{
    public const WIDTH = 80;

    private const ANSI_PATTERN = '/\e\[[0-9;?]*[ -\/]*[@-~]/';

    /**
     * Toute séquence d'échappement qui n'est pas un SGR (`ESC[…m`) : effacement, curseur, OSC…
     */
    private const NON_SGR_PATTERN = '/\e(?!\[[0-9;]*m)(?:\[[0-9;?]*[ -\/]*[@-~]|\][^\a\e]*(?:\a|\e\\\\)?|[ -\/]*[0-~])?/';

    /**
     * Classe de caractères (regex) des glyphes sûrs : saut de ligne, ESC des SGR, ASCII imprimable,
     * Latin-1, Latin étendu A et le reste de WGL4 (présent dans toutes les polices à chasse fixe courantes).
     */
    public const SAFE_CHARACTERS = '\x{0A}\x{1B}\x{20}-\x{7E}\x{A0}-\x{17F}\x{192}\x{1FA}-\x{1FF}\x{2C6}\x{2C7}\x{2C9}'
        .'\x{2D8}-\x{2DD}\x{384}-\x{38A}\x{38C}\x{38E}-\x{3A1}\x{3A3}-\x{3CE}\x{401}-\x{40C}\x{40E}-\x{44F}\x{451}-\x{45C}'
        .'\x{45E}\x{45F}\x{490}\x{491}\x{1E80}-\x{1E85}\x{1EF2}\x{1EF3}\x{2013}-\x{2015}\x{2017}-\x{201E}\x{2020}-\x{2022}'
        .'\x{2026}\x{2030}\x{2032}\x{2033}\x{2039}\x{203A}\x{203C}\x{203E}\x{2044}\x{207F}\x{20A3}\x{20A4}\x{20A7}\x{20AC}'
        .'\x{2105}\x{2113}\x{2116}\x{2122}\x{2126}\x{212E}\x{215B}-\x{215E}\x{2190}-\x{2195}\x{21A8}\x{2202}\x{2206}'
        .'\x{220F}\x{2211}\x{2212}\x{2215}\x{2219}\x{221A}\x{221E}\x{221F}\x{2229}\x{222B}\x{2248}\x{2260}\x{2261}'
        .'\x{2264}\x{2265}\x{2302}\x{2310}\x{2320}\x{2321}\x{2500}\x{2502}\x{250C}\x{2510}\x{2514}\x{2518}\x{251C}'
        .'\x{2524}\x{252C}\x{2534}\x{253C}\x{2550}-\x{256C}\x{2580}\x{2584}\x{2588}\x{258C}\x{2590}-\x{2593}\x{25A0}'
        .'\x{25A1}\x{25AA}-\x{25AC}\x{25B2}\x{25BA}\x{25BC}\x{25C4}\x{25CA}\x{25CB}\x{25CF}\x{25D8}\x{25D9}\x{25E6}'
        .'\x{263A}-\x{263C}\x{2640}\x{2642}\x{2660}\x{2663}\x{2665}\x{2666}\x{266A}\x{266B}\x{FB01}\x{FB02}';

    /**
     * Glyphes courants hors WGL4 et leur équivalent sûr, de même largeur.
     *
     * @var array<string, string>
     */
    public const GLYPH_REPLACEMENTS = [
        '╭' => '┌', '╮' => '┐', '╰' => '└', '╯' => '┘',
        '╱' => '/', '╲' => '\\', '╳' => 'X',
        '▸' => '►', '◂' => '◄', '▶' => '►', '◀' => '◄',
        '◆' => '♦', '◇' => '◊', '◉' => '●', '◎' => '○', '◯' => '○', '◕' => '●',
        '‿' => '_', '∴' => ':', '︵' => '^^',
        '★' => '*', '☆' => '*', '✦' => '*', '✿' => '*', '⚛' => '*', '☄' => '*',
        '☰' => '≡ ', '⌨' => '#', '⏱' => '○', '⚡' => '! ', '✚' => '+', '⚖' => '=', '⛪' => '⌂ ',
        '☀' => '☼', '❤' => '♥', 'ʳ' => 'r', 'ᵉ' => 'e', '₂' => '2',
    ];

    /**
     * Glyphes inconnus remplacés par `?` depuis le dernier `forgetUnknownGlyphs()` (les tests échouent dessus).
     *
     * @var array<string, true>
     */
    private static array $unknownGlyphs = [];

    /**
     * Codes SGR des styles disponibles.
     *
     * @var array<string, string>
     */
    private const STYLES = [
        'bold' => '1',
        'dim' => '2',
        'italic' => '3',
        'underline' => '4',
        'red' => '31',
        'green' => '32',
        'yellow' => '33',
        'blue' => '34',
        'magenta' => '35',
        'cyan' => '36',
        'white' => '37',
        'gray' => '90',
    ];

    /**
     * Glyphes de cadre et de dessin (traits, demi-blocs, trames, carrés) : `?simple` les retire.
     */
    public const DRAWING_PATTERN = '/[\x{2500}-\x{259F}\x{25A0}\x{25A1}\x{25AA}-\x{25AC}]/u';

    /**
     * @param  int  $palette  256 (par défaut, jetons de `Theme` en xterm-256) ou 16 (repli ANSI).
     * @param  bool  $simple  `?simple` : texte linéaire pour les lecteurs d'écran (titres soulignés de `=`,
     *                        listes à tirets, ni cadre ni dessin) ; les composants `App\Terminal\Ui\*` le suivent.
     */
    public function __construct(
        public readonly bool $colors = true,
        public readonly int $palette = 256,
        public readonly bool $simple = false,
    ) {}

    /**
     * Couleurs coupées par `?nocolor` ou par la variable d'environnement `NO_COLOR` (https://no-color.org) ;
     * `?couleurs=16` pour les terminaux sans 256 couleurs.
     */
    public static function forRequest(Request $request): self
    {
        $noColorEnvironment = getenv('NO_COLOR');

        return new self(
            ! $request->query->has('nocolor') && ($noColorEnvironment === false || $noColorEnvironment === ''),
            $request->query('couleurs') === '16' ? 16 : 256,
            $request->query->has('simple'),
        );
    }

    public static function stripAnsi(string $text): string
    {
        return (string) preg_replace(self::ANSI_PATTERN, '', $text);
    }

    public static function width(string $text): int
    {
        return mb_strwidth(self::stripAnsi($text), 'UTF-8');
    }

    /**
     * Applique un ou plusieurs styles (`'bold'`, `'dim'`, `'fg:era1-on bg:era1'`…) ; sans effet si les
     * couleurs sont coupées. `fg:JETON` / `bg:JETON` lisent `Theme` ; un nom inconnu est ignoré.
     */
    public function style(string $text, string $styles): string
    {
        if (! $this->colors || $text === '') {
            return $text;
        }

        $codes = [];

        foreach (preg_split('/\s+/', trim($styles)) ?: [] as $style) {
            if (isset(self::STYLES[$style])) {
                $codes[] = self::STYLES[$style];

                continue;
            }

            [$layer, $token] = array_pad(explode(':', $style, 2), 2, '');

            if (($layer === 'fg' || $layer === 'bg') && Theme::has($token)) {
                $codes[] = Theme::sgr($token, $layer === 'bg', $this->palette);
            }
        }

        return $codes === [] ? $text : "\e[".implode(';', $codes).'m'.$text."\e[0m";
    }

    public function bold(string $text): string
    {
        return $this->style($text, 'bold');
    }

    /**
     * Coupe une ligne trop large (avec « … ») ; les styles d'une ligne coupée sont retirés.
     */
    public function fit(string $line, int $width = self::WIDTH): string
    {
        if (self::width($line) <= $width) {
            return $line;
        }

        return mb_strimwidth(self::stripAnsi($line), 0, $width, '…', 'UTF-8');
    }

    /**
     * Complète une ligne avec des espaces jusqu'à la largeur visible demandée.
     */
    public function pad(string $line, int $width): string
    {
        $line = $this->fit($line, $width);

        return $line.str_repeat(' ', max(0, $width - self::width($line)));
    }

    /**
     * Renvoie le texte à la ligne par mots ; les sauts de ligne du texte sont conservés.
     *
     * @return list<string>
     */
    public function wrap(string $text, int $width = self::WIDTH, string $indent = ''): array
    {
        $available = max(1, $width - self::width($indent));
        $lines = [];

        foreach (explode("\n", $text) as $paragraph) {
            $current = '';

            foreach (preg_split('/ +/', trim($paragraph)) ?: [] as $word) {
                if ($word === '') {
                    continue;
                }

                foreach ($this->splitLongWord($word, $available) as $piece) {
                    $candidate = $current === '' ? $piece : $current.' '.$piece;

                    if (self::width($candidate) <= $available) {
                        $current = $candidate;

                        continue;
                    }

                    $lines[] = $indent.$current;
                    $current = $piece;
                }
            }

            $lines[] = $current === '' ? '' : $indent.$current;
        }

        return $lines;
    }

    public function center(string $text, int $width = self::WIDTH): string
    {
        $text = $this->fit($text, $width);

        return str_repeat(' ', intdiv($width - self::width($text), 2)).$text;
    }

    public function rule(string $character = '─', int $width = self::WIDTH): string
    {
        if ($this->simple && preg_match(self::DRAWING_PATTERN, $character) === 1) {
            return '';
        }

        return str_repeat($character, max(0, intdiv($width, max(1, self::width($character)))));
    }

    /**
     * Titre centré en gras, souligné d'un double trait.
     *
     * @return list<string>
     */
    public function title(string $text, int $width = self::WIDTH): array
    {
        if ($this->simple) {
            return $this->heading($text, '=');
        }

        return [$this->center($this->bold($text), $width), $this->rule('═', $width)];
    }

    /**
     * Titre du mode `?simple` : le texte, souligné de `=` (ou `-`) sur sa largeur.
     *
     * @return list<string>
     */
    public function heading(string $text, string $underline = '='): array
    {
        $text = trim(self::stripAnsi($text));

        return [$this->bold($text), str_repeat($underline, max(1, self::width($text)))];
    }

    /**
     * Cadre autour d'un texte (renvoyé à la ligne) ou de lignes déjà prêtes.
     *
     * @param  string|list<string>  $content
     * @return list<string>
     */
    public function box(string|array $content, ?string $title = null, int $width = self::WIDTH): array
    {
        $inner = max(1, $this->simple ? $width : $width - 4);
        $body = [];

        foreach (is_string($content) ? [$content] : $content as $block) {
            array_push($body, ...$this->wrap($block, $inner));
        }

        return $this->frame($body, $title, $width);
    }

    /**
     * Cadre autour de lignes préformatées (dessins ASCII) : espaces et indentation
     * gardés tels quels, lignes trop larges rognées.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    public function boxLines(array $lines, ?string $title = null, int $width = self::WIDTH): array
    {
        return $this->frame($lines, $title, $width);
    }

    /**
     * @param  list<string>  $body
     * @return list<string>
     */
    private function frame(array $body, ?string $title, int $width): array
    {
        if ($this->simple) {
            return [...($title === null || $title === '' ? [] : $this->heading($title, '-')), ...$body];
        }

        $inner = max(1, $width - 4);
        $top = '┌'.str_repeat('─', $width - 2).'┐';

        if ($title !== null && $title !== '') {
            $label = ' '.$this->fit($title, $width - 6).' ';
            $top = '┌─'.$this->bold($label).str_repeat('─', max(0, $width - 3 - self::width($label))).'┐';
        }

        $lines = [$top];

        foreach ($body as $line) {
            $lines[] = '│ '.$this->pad($line, $inner).' │';
        }

        $lines[] = '└'.str_repeat('─', $width - 2).'┘';

        return $lines;
    }

    /**
     * Tableau aligné ; les colonnes trop larges sont rognées pour tenir dans la largeur.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @return list<string>
     */
    public function table(array $headers, array $rows, int $width = self::WIDTH): array
    {
        $gap = '  ';
        $columns = max(1, count($headers));
        $widths = [];

        for ($column = 0; $column < $columns; $column++) {
            $widths[$column] = self::width($headers[$column] ?? '');

            foreach ($rows as $row) {
                $widths[$column] = max($widths[$column], self::width($row[$column] ?? ''));
            }
        }

        $budget = $width - self::width($gap) * ($columns - 1);

        while (array_sum($widths) > $budget && max($widths) > 1) {
            $widest = array_keys($widths, max($widths))[0];
            $widths[$widest]--;
        }

        $formatRow = function (array $cells) use ($widths, $gap): string {
            $padded = [];

            foreach ($widths as $column => $columnWidth) {
                $padded[] = $this->pad((string) ($cells[$column] ?? ''), $columnWidth);
            }

            return rtrim(implode($gap, $padded));
        };

        $lines = [$this->bold($formatRow($headers)), $this->rule('─', min($width, array_sum($widths) + self::width($gap) * ($columns - 1)))];

        foreach ($rows as $row) {
            $lines[] = $formatRow($row);
        }

        return $lines;
    }

    /**
     * Assemble l'écran final : une ligne par entrée, aucune au-delà de 80 colonnes, saut de ligne final.
     *
     * @param  list<string|list<string>>  $lines
     */
    public function render(array $lines): string
    {
        $output = [];

        foreach ($lines as $line) {
            foreach (is_array($line) ? $line : [$line] as $entry) {
                foreach (explode("\n", $entry) as $physicalLine) {
                    $physicalLine = rtrim(self::sanitize(rtrim($physicalLine)));
                    $physicalLine = $this->colors ? $physicalLine : self::stripAnsi($physicalLine);

                    if ($this->simple) {
                        $physicalLine = $this->linear($physicalLine);

                        if ($physicalLine === null || ($physicalLine === '' && end($output) === '')) {
                            continue;
                        }
                    }

                    $output[] = $this->fit($physicalLine);
                }
            }
        }

        if ($this->simple) {
            while ($output !== [] && $output[0] === '') {
                array_shift($output);
            }
        }

        return implode("\n", $output)."\n";
    }

    /**
     * Filet du mode `?simple` : retire les glyphes de cadre et de dessin restants et les espaces
     * d'alignement ; une ligne qui n'était qu'un dessin disparaît (`null`). Les soulignés `=` / `-`
     * des titres sont gardés.
     */
    private function linear(string $line): ?string
    {
        $visible = trim(self::stripAnsi($line));

        if ($visible === '' || preg_match('/^(=+|-+)$/', $visible) === 1) {
            return $visible;
        }

        $line = (string) preg_replace(self::DRAWING_PATTERN, ' ', $line);
        $line = trim((string) preg_replace('/ {2,}/', ' ', $line));

        return preg_match('/[\p{L}\p{N}]/u', self::stripAnsi($line)) === 1 ? $line : null;
    }

    /**
     * Filet de sécurité de toute sortie terminal (design.md § 12), aussi pour les sorties streamées :
     * retire les séquences non SGR et les caractères de contrôle (sauf le saut de ligne), remplace les
     * glyphes connus hors WGL4 (`GLYPH_REPLACEMENTS`), retire chaque emoji avec l'espace qui le suit,
     * et remplace tout autre glyphe hors liste par `?` (un par colonne) en le notant dans `unknownGlyphs()`.
     */
    public static function sanitize(string $text): string
    {
        if (! preg_match('/[^\x20-\x7E\n]/', $text)) {
            return $text;
        }

        $text = mb_scrub($text, 'UTF-8');
        $text = (string) preg_replace(self::NON_SGR_PATTERN, '', $text);
        $text = (string) preg_replace(['/\t/', '/[\x00-\x08\x0B-\x1A\x1C-\x1F\x7F\x{80}-\x{9F}]/u'], [' ', ''], $text);
        $text = strtr($text, self::GLYPH_REPLACEMENTS);

        $text = (string) preg_replace_callback(
            '/(\p{Extended_Pictographic}|[\x{1F1E6}-\x{1F1FF}])((?:[\x{FE0E}\x{FE0F}\x{20E3}\x{1F3FB}-\x{1F3FF}\x{E0020}-\x{E007F}]|\x{200D}(?:\p{Extended_Pictographic}|[\x{1F1E6}-\x{1F1FF}]))*)( ?)/u',
            fn (array $match): string => self::isSafe($match[1]) && ! str_contains($match[2], "\u{200D}") ? $match[1].$match[3] : '',
            $text,
        );

        $text = (string) preg_replace('/[\x{200B}-\x{200F}\x{2060}-\x{2064}\x{FE00}-\x{FE0F}\x{FEFF}]/u', '', $text);

        return (string) preg_replace_callback(
            '/[^'.self::SAFE_CHARACTERS.']/u',
            function (array $match): string {
                self::$unknownGlyphs[$match[0]] = true;

                return str_repeat('?', mb_strwidth($match[0], 'UTF-8'));
            },
            $text,
        );
    }

    /**
     * Glyphes inconnus rencontrés par `sanitize()` depuis le dernier `forgetUnknownGlyphs()`.
     *
     * @return list<string>
     */
    public static function unknownGlyphs(): array
    {
        return array_map('strval', array_keys(self::$unknownGlyphs));
    }

    public static function forgetUnknownGlyphs(): void
    {
        self::$unknownGlyphs = [];
    }

    private static function isSafe(string $glyph): bool
    {
        return preg_match('/^['.self::SAFE_CHARACTERS.']$/u', $glyph) === 1;
    }

    /**
     * Découpe un mot plus large que la ligne en morceaux qui tiennent.
     *
     * @return list<string>
     */
    private function splitLongWord(string $word, int $width): array
    {
        if (self::width($word) <= $width) {
            return [$word];
        }

        $word = self::stripAnsi($word);
        $pieces = [];

        while ($word !== '') {
            $piece = mb_strimwidth($word, 0, $width, '', 'UTF-8');

            if ($piece === '') {
                $piece = mb_substr($word, 0, 1, 'UTF-8');
            }

            $pieces[] = $piece;
            $word = mb_substr($word, mb_strlen($piece, 'UTF-8'), null, 'UTF-8');
        }

        return $pieces;
    }
}
