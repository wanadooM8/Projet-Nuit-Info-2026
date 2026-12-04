<?php

namespace App\Terminal\Screens;

use App\Http\Controllers\Museum\CorridorController;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Sticker;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accueil curl, l'entrée du musée (palier éliminatoire du défi « curl-moi ça ») : bandeau et pastilles
 * des 4 époques, le prompt de l'intro du site, le logo maison, le propos en 3 lignes, Kairo, les
 * commandes. Moins de 40 lignes : tout tient dans un terminal, et le bas suffit seul.
 */
final class HomeScreen implements Screen
{
    private const INDENT = '   ';

    /**
     * Logo maison « LE MUSÉE / DES RÉUSSITES » : lettres de 5 pixels en demi-blocs, l'accent de É
     * posé dans l'interlettre. Une seule couleur (design.md § 10.1 : pas de texte en dégradé).
     *
     * @var list<string>
     */
    private const LOGO = [
        '▄   ▄▄▄   ▄   ▄ ▄ ▄ ▄▄▄ ▄▄▄▀▄▄▄',
        '█   █▄    █▀▄▀█ █ █ █▄▄ █▄  █▄',
        '█▄▄ █▄▄   █   █ █▄█ ▄▄█ █▄▄ █▄▄',
        '▄▄  ▄▄▄ ▄▄▄   ▄▄  ▄▄▄▀▄ ▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄',
        '█ █ █▄  █▄▄   █▄▀ █▄  █ █ █▄▄ █▄▄  █   █  █▄  █▄▄',
        '█▄▀ █▄▄ ▄▄█   █ █ █▄▄ █▄█ ▄▄█ ▄▄█ ▄█▄  █  █▄▄ ▄▄█',
    ];

    private const ERA_COUNT = 4;

    private const DEFAULT_PROMPT = 'n\'importe quoi';

    private const PROMPT_WIDTH = 60;

    private const FALLBACK_GREETING = 'Bienvenue au Musée des Réussites ! Je suis Kairo, ton guide. Choisis une commande ci-dessous.';

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $year = CorridorController::ARRIVAL_YEAR;
        $malice = $this->exhibits->maliceFor($year);
        $prompt = self::visitorPrompt($request);

        $lines = [
            $this->band($canvas, $year),
            '',
            array_map(
                fn (string $line): string => self::INDENT.$line,
                Sticker::lines($canvas, ['> '.$prompt.'▌'], null, Canvas::WIDTH - 6),
            ),
            self::INDENT.$canvas->style('░▒▓ ERREUR TEMPORELLE ▓▒░', 'bold fg:era2-accent bg:era2')
                .' projeté en '.$canvas->bold((string) $year),
            '',
            array_map(fn (string $line): string => self::INDENT.$canvas->style($line, 'fg:era1'), self::LOGO),
            '',
            $this->purpose($canvas, $year),
            '',
            array_map(
                fn (string $line): string => self::INDENT.$line,
                Kairo::says($canvas, $this->greeting($year, $malice, $prompt), $malice, Canvas::WIDTH - 3, 'grand'),
            ),
            '',
            CommandList::render($canvas, $this->commands(), Canvas::WIDTH, self::INDENT),
            '',
            self::INDENT.$canvas->style("⌂ Tu es à l'accueil, en {$year} · sans couleurs : ajoute ?nocolor", 'dim'),
        ];

        return $canvas->render($lines);
    }

    /**
     * Bandeau du musée : le nom, puis les 4 époques en pastilles de leur couleur (l'époque de
     * l'année d'arrivée pleine quand les couleurs sont coupées) et l'année où l'on se trouve.
     *
     * @return list<string>
     */
    private function band(Canvas $canvas, int $year): array
    {
        $left = 'Le Musée des Réussites · 2006 → 2046';
        $here = "  tu es en {$year}";
        $currentEra = $this->exhibits->eraFor($year)->id;

        if ($canvas->simple) {
            return Band::plain($canvas, $left, trim($here));
        }

        if (! $canvas->colors) {
            $pastilles = [];

            for ($era = 1; $era <= self::ERA_COUNT; $era++) {
                $pastilles[] = $era === $currentEra ? '██' : '▒▒';
            }

            return Band::plain($canvas, $left, implode(' ', $pastilles).$here, 'cream', 'ink');
        }

        $surface = 'bold fg:ink bg:cream';
        $pastilles = '';

        for ($era = 1; $era <= self::ERA_COUNT; $era++) {
            $pastilles .= ($era > 1 ? $canvas->style(' ', $surface) : '').$canvas->style('██', "fg:era{$era} bg:cream");
        }

        $rightWidth = Canvas::width($pastilles) + Canvas::width($here) + 1;
        $leftText = $canvas->pad(' '.$left, Canvas::WIDTH - $rightWidth);

        return [$canvas->style($leftText, $surface).$pastilles.$canvas->style($here.' ', $surface)];
    }

    /**
     * Le propos du musée, en exactement 3 lignes.
     *
     * @return list<string>
     */
    private function purpose(Canvas $canvas, int $year): array
    {
        return [
            self::INDENT.'Tu as tapé n\'importe quoi dans le prompt d\'une IA obscure : te voilà',
            self::INDENT.$canvas->bold("en {$year}").'. '.$canvas->bold('41 salles').', une par année, une réussite humaine dans chacune :',
            self::INDENT."réelle avant {$year}, imaginée après. Ton guide : Kairo, l'IA en question.",
        ];
    }

    /**
     * Les commandes du musée, libellé court → commande curl.
     *
     * @return array<string, string>
     */
    private function commands(): array
    {
        $commands = [];

        foreach (Commands::available() as $command) {
            $commands[$command['label']] = Commands::curl($command);
        }

        return $commands;
    }

    /**
     * Réplique d'accueil de Kairo (`terminal.greeting`) au niveau de malice de l'année d'arrivée.
     */
    private function greeting(int $year, int $malice, string $prompt): string
    {
        return Kairo::line('terminal.greeting', $malice, ['year' => $year, 'prompt' => $prompt])
            ?? self::FALLBACK_GREETING;
    }

    /**
     * `?prompt=…` : le texte du visiteur dans le prompt de l'intro, sans caractère de contrôle ni
     * balise, en glyphes sûrs, sur 60 colonnes au plus.
     */
    private static function visitorPrompt(Request $request): string
    {
        $raw = $request->query('prompt');

        if (! is_string($raw)) {
            return self::DEFAULT_PROMPT;
        }

        $text = (string) preg_replace('/\p{C}+/u', '', $raw);
        $text = (string) preg_replace('/[^'.Canvas::SAFE_CHARACTERS.']/u', '?', str_replace(['<', '>'], '', $text));
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if ($text === '') {
            return self::DEFAULT_PROMPT;
        }

        return mb_strimwidth($text, 0, self::PROMPT_WIDTH, '…', 'UTF-8');
    }
}
