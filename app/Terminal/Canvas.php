<?php

namespace App\Terminal;

use Illuminate\Http\Request;

/**
 * Boîte à outils des écrans terminal : texte sur 80 colonnes, cadres, tableaux et couleurs ANSI.
 *
 * Les largeurs sont des largeurs **visibles** : les séquences ANSI ne comptent pas et les caractères
 * larges (emoji, idéogrammes) comptent pour deux colonnes. `render()` garantit qu'aucune ligne ne
 * dépasse 80 colonnes.
 */
final class Canvas
{
    public const WIDTH = 80;

    private const ANSI_PATTERN = '/\e\[[0-9;?]*[ -\/]*[@-~]/';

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

    public function __construct(public readonly bool $colors = true) {}

    /**
     * Couleurs coupées par `?nocolor` ou par la variable d'environnement `NO_COLOR` (https://no-color.org).
     */
    public static function forRequest(Request $request): self
    {
        $noColorEnvironment = getenv('NO_COLOR');

        return new self(
            ! $request->query->has('nocolor') && ($noColorEnvironment === false || $noColorEnvironment === ''),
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
     * Applique un ou plusieurs styles (`'cyan'`, `'bold red'`…) ; sans effet si les couleurs sont coupées.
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
        return str_repeat($character, max(0, intdiv($width, max(1, self::width($character)))));
    }

    /**
     * Titre centré en gras, souligné d'un double trait.
     *
     * @return list<string>
     */
    public function title(string $text, int $width = self::WIDTH): array
    {
        return [$this->center($this->bold($text), $width), $this->rule('═', $width)];
    }

    /**
     * Cadre arrondi autour d'un texte (renvoyé à la ligne) ou de lignes déjà prêtes.
     *
     * @param  string|list<string>  $content
     * @return list<string>
     */
    public function box(string|array $content, ?string $title = null, int $width = self::WIDTH): array
    {
        $inner = max(1, $width - 4);
        $body = [];

        foreach (is_string($content) ? [$content] : $content as $block) {
            array_push($body, ...$this->wrap($block, $inner));
        }

        return $this->frame($body, $title, $width);
    }

    /**
     * Cadre arrondi autour de lignes préformatées (dessins ASCII) : espaces et indentation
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
        $inner = max(1, $width - 4);
        $top = '╭'.str_repeat('─', $width - 2).'╮';

        if ($title !== null && $title !== '') {
            $label = ' '.$this->fit($title, $width - 6).' ';
            $top = '╭─'.$this->bold($label).str_repeat('─', max(0, $width - 3 - self::width($label))).'╮';
        }

        $lines = [$top];

        foreach ($body as $line) {
            $lines[] = '│ '.$this->pad($line, $inner).' │';
        }

        $lines[] = '╰'.str_repeat('─', $width - 2).'╯';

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
                    $physicalLine = rtrim($physicalLine);
                    $output[] = $this->fit($this->colors ? $physicalLine : self::stripAnsi($physicalLine));
                }
            }
        }

        return implode("\n", $output)."\n";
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
