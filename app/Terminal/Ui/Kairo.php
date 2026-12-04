<?php

namespace App\Terminal\Ui;

use App\Terminal\Canvas;
use Illuminate\Support\Arr;
use Throwable;

/**
 * Kairo en terminal : le sablier du site (SPEC.md § 6) en pixel art, sa bulle, ses libellés et ses répliques.
 *
 * Chaque caractère du sprite porte deux pixels (demi-blocs ▀ ▄ █, premier plan ET fond explicites) : cadre
 * `ink`, chapeaux `era1`, verre `cream`, sable `era1-accent` dont les grains virent un à un au rouge `alert`
 * quand la malice monte (tous rouges à 5), écran `era2` où le visage s'affiche en `era2-on`. Les pixels
 * transparents gardent le fond du terminal, clair ou sombre. Sans couleurs, la même silhouette en ▀▄█░▒▓.
 *
 * Sortie de `Kairo::sprite($canvas, 0)` sans couleurs (11 × 9) :
 *
 * ```text
 * ███████████
 *  █▒▓▓▓▓▓▒█      sable du haut (▒ : verre et sable mêlés)
 *   █░▒▓▒░█
 *   ▄▄█▓█▄▄       le filet de sable entre dans l'écran
 *   █ ^_^ █       écran-visage (malice 4 : `█ Ò_Ó▒█`, malice 5 : `█▒×_×▒█`)
 *   ▀▀█▓█▀▀
 *   █░▒▓▒░█
 *  █▒▓▓▓▓▓▒█      sable du bas
 * ███████████
 * ```
 *
 * Sortie de `Kairo::says($canvas, 'Bienvenue. Tout est normal ici.', 2)` sans couleurs (sprite `petit`,
 * bulle `cream` et texte `ink` en couleurs, centrée sur l'écran-visage, resserrée sur le texte) :
 *
 * ```text
 * ███████
 *  ▀▓▓▓▀   ┌─ Kairo · malicieuse ────────────┐
 *  █¬_¬█  ◄│ Bienvenue. Tout est normal ici. │
 *  ▄▓▓▓▄   └─────────────────────────────────┘
 * ███████
 * ```
 */
final class Kairo
{
    public const MAX_MALICE = 5;

    /**
     * Libellés de la bulle, épinglés par les tests des écrans.
     *
     * @var array<int, string>
     */
    private const LABELS = [
        0 => 'Kairo · serviable',
        1 => 'Kairo · taquine',
        2 => 'Kairo · malicieuse',
        3 => 'Kairo · sournoise',
        4 => 'Kairo · menaçante',
        5 => 'Kairo · PRISE DE CONTRÔLE',
    ];

    /**
     * Visages de l'écran (trois colonnes, aucun `<`).
     *
     * @var array<int, string>
     */
    private const FACES = [
        0 => '^_^',
        1 => '^_~',
        2 => '¬_¬',
        3 => 'ò_ó',
        4 => 'Ò_Ó',
        5 => '×_×',
    ];

    /**
     * Dessins en pixels : deux lignes de pixels par ligne de texte, et la ligne de l'écran (`screen`) en texte.
     * Légende : `.` transparent, `K` contour (ink), `P` chapeau (era1), `C` verre (cream), `S` sable,
     * `N` écran (era2), `#` une lettre du visage.
     *
     * @var array<string, array{top: list<string>, screen: string, bottom: list<string>}>
     */
    private const SPRITES = [
        'grand' => [
            'top' => [
                'PPPPPPPPPPP',
                'KKKKKKKKKKK',
                '.KSSSSSSSK.',
                '.KCSSSSSCK.',
                '..KCSSSCK..',
                '..KCCSCCK..',
                '....KSK....',
                '..KKKKKKK..',
            ],
            'screen' => '..KN###NK..',
            'bottom' => [
                '..KKKKKKK..',
                '....KSK....',
                '..KCCSCCK..',
                '..KCSSSCK..',
                '.KCSSSSSCK.',
                '.KSSSSSSSK.',
                'KKKKKKKKKKK',
                'PPPPPPPPPPP',
            ],
        ],
        'petit' => [
            'top' => [
                'PPPPPPP',
                'KKKKKKK',
                '.KSSSK.',
                '..KSK..',
            ],
            'screen' => '.K###K.',
            'bottom' => [
                '..KSK..',
                '.KSSSK.',
                'KKKKKKK',
                'PPPPPPP',
            ],
        ],
    ];

    /**
     * Jetons `App\Terminal\Theme` des pixels.
     *
     * @var array<string, string>
     */
    private const PIXEL_TOKENS = [
        'K' => 'ink',
        'P' => 'era1',
        'C' => 'cream',
        'S' => 'era1-accent',
        'N' => 'era2',
    ];

    /**
     * Matrice de Bayer 4 × 4 : ordre dans lequel les grains de sable virent au rouge.
     *
     * @var list<list<int>>
     */
    private const BAYER = [
        [0, 8, 2, 10],
        [12, 4, 14, 6],
        [3, 11, 1, 9],
        [15, 7, 13, 5],
    ];

    private const SCRIPT_PATH = 'content/mascot/lines.json';

    /**
     * Le sablier en pixel art, lignes de largeur visible constante.
     *
     * @param  'grand'|'petit'|string  $size  `grand` (11 × 9 : accueil, /mascotte) ou `petit` (7 × 5 : à côté d'une bulle)
     * @return list<string>
     */
    public static function sprite(Canvas $canvas, int $malice, string $size = 'grand'): array
    {
        if ($canvas->simple) {
            return [];
        }

        $malice = self::clampMalice($malice);
        $sprite = self::SPRITES[$size] ?? self::SPRITES['grand'];
        $lines = [];

        foreach (array_chunk($sprite['top'], 2) as $index => [$upper, $lower]) {
            $lines[] = self::pixelLine($canvas, $upper, $lower, $index * 2, $malice);
        }

        $lines[] = self::screenLine($canvas, $sprite['screen'], $malice);

        $offset = count($sprite['top']);

        foreach (array_chunk($sprite['bottom'], 2) as $index => [$upper, $lower]) {
            $lines[] = self::pixelLine($canvas, $upper, $lower, $offset + $index * 2, $malice);
        }

        return $lines;
    }

    /**
     * Kairo à gauche, sa bulle à droite (pointe `◄` vers l'écran-visage), titrée `label($malice)`.
     *
     * La bulle se resserre sur le texte ; aucune ligne ne dépasse `$width` colonnes visibles.
     *
     * @return list<string>
     */
    public static function says(Canvas $canvas, string $text, int $malice, int $width = Canvas::WIDTH, string $size = 'petit'): array
    {
        if ($canvas->simple) {
            return $canvas->wrap('Kairo dit : '.Canvas::stripAnsi($text), $width);
        }

        $malice = self::clampMalice($malice);
        $sprite = self::sprite($canvas, $malice, $size);
        $spriteWidth = Canvas::width($sprite[0]);
        $faceRow = intdiv(count($sprite), 2);

        $bubble = self::bubble($canvas, $text, $malice, max(8, $width - $spriteWidth - 2));
        $bubbleWidth = Canvas::width($bubble[0]);

        $height = max(count($sprite), count($bubble));
        $spriteTop = count($bubble) > count($sprite) ? $height - count($sprite) : 0;
        $face = $spriteTop + $faceRow;
        $bubbleTop = count($bubble) >= count($sprite)
            ? 0
            : max(0, min($height - count($bubble), $face - intdiv(count($bubble) - 1, 2)));
        $pointer = max($bubbleTop + 1, min($bubbleTop + count($bubble) - 2, $face));

        $lines = [];

        for ($row = 0; $row < $height; $row++) {
            $left = $sprite[$row - $spriteTop] ?? str_repeat(' ', $spriteWidth);
            $right = $bubble[$row - $bubbleTop] ?? str_repeat(' ', $bubbleWidth);
            $lines[] = $left.' '.($row === $pointer ? $canvas->bold('◄') : ' ').$right;
        }

        return $lines;
    }

    /**
     * Libellé de la bulle selon la malice (0 serviable … 5 prise de contrôle).
     */
    public static function label(int $malice): string
    {
        return self::LABELS[self::clampMalice($malice)];
    }

    /**
     * Une réplique de `resources/content/mascot/lines.json` : `contexts.<contexte>` (`room-entered`,
     * `success.vote`…) ou `terminal.…` (`terminal.greeting`, `terminal.chat.bonjour`), au niveau de malice
     * demandé (ou au plus proche en dessous).
     * `{year}`, `{title}`, `{prompt}`… sont remplacés par `$variables` (`['year' => 2012]`).
     *
     * @param  array<string, string|int>  $variables
     * @return string|null `null` si la réplique manque ou si le fichier est illisible
     */
    public static function line(string $context, int $malice, array $variables = []): ?string
    {
        $script = self::script();

        if ($script === null) {
            return null;
        }

        $buckets = str_starts_with($context, 'terminal.')
            ? data_get($script['terminal'] ?? null, substr($context, strlen('terminal.')))
            : ($script['contexts'][$context] ?? null);

        if (! is_array($buckets)) {
            return null;
        }

        for ($level = self::clampMalice($malice); $level >= 0; $level--) {
            $bucket = $buckets[$level] ?? null;
            $candidates = is_array($bucket) ? array_values(array_filter($bucket, is_string(...))) : [];

            if ($candidates !== []) {
                return self::fill((string) Arr::random($candidates), $variables);
            }
        }

        return null;
    }

    private static function clampMalice(int $malice): int
    {
        return max(0, min(self::MAX_MALICE, $malice));
    }

    /**
     * Une ligne de texte = deux lignes de pixels (haut et bas de chaque caractère).
     */
    private static function pixelLine(Canvas $canvas, string $upper, string $lower, int $y, int $malice): string
    {
        $cells = [];

        for ($x = 0; $x < strlen($upper); $x++) {
            $cells[] = $canvas->colors
                ? self::colorCell(self::pixelToken($upper[$x], $x, $y, $malice), self::pixelToken($lower[$x], $x, $y + 1, $malice))
                : [self::plainCell($upper[$x], $lower[$x]), ''];
        }

        return self::paint($canvas, $cells);
    }

    /**
     * La ligne de l'écran : cadre, fond `era2`, visage en `era2-on`, fissures (`▒`) dès la malice 4.
     */
    private static function screenLine(Canvas $canvas, string $template, int $malice): string
    {
        $face = mb_str_split(self::FACES[$malice]);
        $pads = 0;
        $padCount = substr_count($template, 'N');
        $cells = [];

        foreach (str_split($template) as $pixel) {
            $cells[] = match ($pixel) {
                'K' => $canvas->colors ? ['█', 'fg:ink bg:ink'] : ['█', ''],
                '#' => [array_shift($face) ?? ' ', 'bold fg:era2-on bg:era2'],
                'N' => self::screenPad($malice, $padCount - ++$pads),
                default => [' ', ''],
            };
        }

        return self::paint($canvas, $cells);
    }

    /**
     * Marge de l'écran : intacte, ou fissurée (malice 4 à droite, malice 5 des deux côtés).
     *
     * @return array{0: string, 1: string}
     */
    private static function screenPad(int $malice, int $fromRight): array
    {
        $cracked = $malice >= self::MAX_MALICE || ($malice === self::MAX_MALICE - 1 && $fromRight === 0);

        return $cracked
            ? ['▒', ($malice >= self::MAX_MALICE ? 'fg:alert' : 'fg:love').' bg:era2']
            : [' ', 'bg:era2'];
    }

    /**
     * Jeton d'un pixel, `null` s'il est transparent ; le sable vire au rouge grain par grain.
     */
    private static function pixelToken(string $pixel, int $x, int $y, int $malice): ?string
    {
        if ($pixel === 'S' && self::BAYER[$y % 4][$x % 4] * self::MAX_MALICE < $malice * 16) {
            return 'alert';
        }

        return self::PIXEL_TOKENS[$pixel] ?? null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function colorCell(?string $top, ?string $bottom): array
    {
        return match (true) {
            $top === null && $bottom === null => [' ', ''],
            $top === $bottom => ['█', "fg:{$top} bg:{$top}"],
            $top === null => ['▄', "fg:{$bottom}"],
            $bottom === null => ['▀', "fg:{$top}"],
            default => ['▀', "fg:{$top} bg:{$bottom}"],
        };
    }

    /**
     * Même silhouette sans couleurs : contour plein, verre `░`, sable `▓`, mélange verre et sable `▒`.
     */
    private static function plainCell(string $top, string $bottom): string
    {
        $density = static fn (string $pixel): int => match ($pixel) {
            'C' => 1,
            'S' => 2,
            'K', 'P', 'N' => 3,
            default => 0,
        };

        [$upper, $lower] = [$density($top), $density($bottom)];

        return match (true) {
            $upper === $lower => [' ', '░', '▓', '█'][$upper],
            $upper === 2 || $lower === 2 => min($upper, $lower) === 1 ? '▒' : '▓',
            $upper === 3 => '▀',
            $lower === 3 => '▄',
            default => ' ',
        };
    }

    /**
     * Assemble des cellules `[glyphe, styles]` en regroupant les suites de même style (moins d'octets).
     *
     * @param  list<array{0: string, 1: string}>  $cells
     */
    private static function paint(Canvas $canvas, array $cells): string
    {
        $line = '';
        $run = '';
        $runStyle = null;

        foreach ($cells as [$glyph, $style]) {
            if ($runStyle !== null && $style !== $runStyle) {
                $line .= $runStyle === '' ? $run : $canvas->style($run, $runStyle);
                $run = '';
            }

            $run .= $glyph;
            $runStyle = $style;
        }

        return $line.($runStyle === null || $runStyle === '' ? $run : $canvas->style($run, $runStyle));
    }

    /**
     * Bulle à coins droits : fond `cream` et texte `ink` en couleurs, titre `label($malice)` dans le trait du haut.
     *
     * @return list<string>
     */
    private static function bubble(Canvas $canvas, string $text, int $malice, int $maxWidth): array
    {
        $label = self::label($malice);
        $maxInner = max(4, $maxWidth - 4);
        $wrapped = $canvas->wrap($text, $maxInner);
        $label = $canvas->fit($label, max(1, $maxInner - 2));
        $inner = min($maxInner, max(Canvas::width($label) + 2, ...array_map(Canvas::width(...), $wrapped)));

        $paper = 'fg:ink bg:cream';
        $titleStyle = $malice >= self::MAX_MALICE ? 'bold fg:alert bg:cream' : 'bold fg:ink bg:cream';

        $lines = [
            $canvas->style('┌─ ', $paper)
                .$canvas->style($label, $titleStyle)
                .$canvas->style(' '.str_repeat('─', max(0, $inner - Canvas::width($label) - 1)).'┐', $paper),
        ];

        foreach ($wrapped as $textLine) {
            $lines[] = $canvas->style('│ '.$canvas->pad(Canvas::stripAnsi($textLine), $inner).' │', $paper);
        }

        $lines[] = $canvas->style('└'.str_repeat('─', $inner + 2).'┘', $paper);

        return $lines;
    }

    /**
     * Remplace `{variable}` ; les `<` d'une saisie du visiteur deviennent des guillemets (aucune balise en terminal).
     *
     * @param  array<string, string|int>  $variables
     */
    private static function fill(string $line, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $name => $value) {
            $replacements['{'.trim($name, '{}').'}'] = strtr((string) $value, ['<' => '«', '>' => '»']);
        }

        return strtr($line, $replacements);
    }

    /**
     * Les répliques, lues une fois par requête ; `null` si le fichier manque ou n'est pas du JSON.
     *
     * @return array<string, mixed>|null
     */
    private static function script(): ?array
    {
        return once(static function (): ?array {
            try {
                $decoded = json_decode(
                    (string) file_get_contents(resource_path(self::SCRIPT_PATH)),
                    true,
                    flags: JSON_THROW_ON_ERROR,
                );
            } catch (Throwable) {
                return null;
            }

            return is_array($decoded) ? $decoded : null;
        });
    }
}
