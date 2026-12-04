<?php

namespace App\Terminal\Screens;

use App\Http\Controllers\Museum\CorridorController;
use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Accueil curl (palier éliminatoire du défi) : nom, propos en 3 lignes, commandes, Kairo qui salue.
 */
final class HomeScreen implements Screen
{
    /** @var list<string> */
    private const LOGO = [
        ' __  __  _   _  ___  ___  ___ ',
        '|  \/  || | | |/ __|| __|| __|',
        '| |\/| || |_| |\__ \| _| | _| ',
        '|_|  |_| \___/ |___/|___||___|',
    ];

    /** @var list<string> */
    private const KAIRO = [
        ' ▄▄▄▄▄▄▄ ',
        ' ╲ ◕ ◕ ╱ ',
        '  ╲ ‿ ╱  ',
        '   ╲:╱   ',
        '   ╱:╲   ',
        '  ╱ ∴ ╲  ',
        ' ▀▀▀▀▀▀▀ ',
    ];

    private const FALLBACK_GREETING = 'Bienvenue au Musée des Réussites ! Je suis Kairo, ton guide. Choisis une commande ci-dessous.';

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $lines = [''];

        foreach (self::LOGO as $logoLine) {
            $lines[] = $canvas->center($canvas->style($logoLine, 'bold cyan'));
        }

        $lines[] = $canvas->center($canvas->bold('Le Musée des Réussites').' · 2006 → 2046');
        $lines[] = '';
        array_push($lines, ...$canvas->wrap(
            'Tu as tapé n\'importe quoi dans le prompt d\'une IA obscure : te voilà en 2026. '
            .'41 salles, une par année, une réussite humaine dans chacune (réelle avant 2026, '
            .'imaginée après). Ton guide : Kairo, l\'IA en question.',
            Canvas::WIDTH - 2,
            '  ',
        ));
        $lines[] = '';
        array_push($lines, ...$this->kairoSays($canvas));
        $lines[] = '';
        $lines[] = '  '.$canvas->bold('Commandes');
        $lines[] = '  '.$canvas->rule('─', Canvas::WIDTH - 4);

        foreach (Commands::available() as $command) {
            $lines[] = '  ▸ '.$command['summary'];
            $lines[] = '    '.$canvas->style(Commands::curl($command), 'cyan');
        }

        $lines[] = '';
        $lines[] = '  '.$canvas->style('Sans couleurs : ajoute ?nocolor à l\'adresse.', 'gray');
        $lines[] = '';

        return $canvas->render($lines);
    }

    /**
     * Kairo en ASCII, sa bulle à droite.
     *
     * @return list<string>
     */
    private function kairoSays(Canvas $canvas): array
    {
        $artWidth = 12;
        $bubble = $canvas->box($this->greeting(), 'Kairo', Canvas::WIDTH - $artWidth - 2);
        $lines = [];

        for ($row = 0; $row < max(count(self::KAIRO), count($bubble)); $row++) {
            $art = $canvas->style(self::KAIRO[$row] ?? '', 'yellow');
            $lines[] = '  '.$canvas->pad($art, $artWidth).($bubble[$row] ?? '');
        }

        return $lines;
    }

    /**
     * Réplique d'accueil (CNT-05) au niveau de malice de l'année d'arrivée.
     */
    private function greeting(): string
    {
        $year = CorridorController::ARRIVAL_YEAR;

        try {
            $script = json_decode(
                (string) file_get_contents(resource_path('content/mascot/lines.json')),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
            $candidates = $script['terminal']['greeting'][(string) $this->exhibits->maliceFor($year)] ?? [];
        } catch (Throwable) {
            $candidates = [];
        }

        $greeting = is_array($candidates) && $candidates !== [] ? (string) Arr::random($candidates) : self::FALLBACK_GREETING;

        return str_replace('{year}', (string) $year, $greeting);
    }
}
