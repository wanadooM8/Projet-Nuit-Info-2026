<?php

namespace App\Terminal\Screens;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Présentation de Kairo en ASCII (`/mascotte`), humeur selon `?annee=`.
 */
final class MascotScreen implements Screen
{
    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = $this->resolveYear($request);
        $malice = $this->exhibits->maliceFor($year);
        $root = $request->root();

        [$mood, $color, $face] = $this->mood($malice);
        $greeting = str_replace('{year}', (string) $year, $this->greeting($malice));

        if ($malice >= 4) {
            $greeting = TextGlitch::corrupt($greeting, $malice, $year);
        }

        $art = [
            '      .─────────.      ',
            '      │ ░░░░░░░ │      ',
            '       ╲  ░░░  ╱       ',
            '     ┌──┴─────┴──┐     ',
            "     │  {$face}  │     ",
            '     └──┬─────┬──┘     ',
            '       ╱  ▓▓▓  ╲       ',
            '      │ ▓▓▓▓▓▓▓ │      ',
            '      `─────────\'      ',
        ];

        $styledArt = array_map(
            static fn (string $line): string => $canvas->center($canvas->style($line, $color)),
            $art,
        );

        $lines = [
            '',
            $canvas->title("KAIRO · {$mood}"),
            $canvas->center($canvas->style("Année observée : {$year} (malice {$malice}/5)", 'gray')),
            '',
            ...$styledArt,
            '',
            ...$canvas->box($canvas->wrap($greeting, Canvas::WIDTH - 4), 'Kairo'),
            '',
            $canvas->rule('─'),
            $canvas->bold('Commandes'),
            '  → Visiter la salle :',
            '    '.$canvas->style("curl -sL {$root}/annee/{$year}", 'cyan'),
            '  ✦ Voyage animé :',
            '    '.$canvas->style("curl -sL {$root}/voyage/{$year}", 'magenta'),
            '  ☰ Plan du musée :',
            '    '.$canvas->style("curl -sL {$root}/plan", 'cyan'),
            '',
        ];

        return new Response($canvas->render($lines), Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    private function resolveYear(Request $request): int
    {
        $year = (int) $request->query('annee', '2026');

        if ($year < ExhibitRepository::MIN_YEAR || $year > ExhibitRepository::MAX_YEAR) {
            return 2026;
        }

        return $year;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function mood(int $malice): array
    {
        return match (true) {
            $malice <= 0 => ['serviable', 'cyan', '^ ‿ ^'],
            $malice === 1 => ['taquine', 'green', '• ‿ ~'],
            $malice === 2 => ['malicieuse', 'yellow', '- ‿ -'],
            $malice === 3 => ['sournoise', 'magenta', '¬ ‿ ¬'],
            $malice === 4 => ['menaçante', 'red', '▸ ︵ ◂'],
            default => ['PRISE DE CONTRÔLE', 'bold red', '! _ !'],
        };
    }

    private function greeting(int $malice): string
    {
        $fallback = 'Bonjour ! Je suis Kairo, votre guide dans le Musée des Réussites.';
        $path = resource_path('content/mascot/lines.json');

        if (! File::isFile($path)) {
            return $fallback;
        }

        $decoded = json_decode((string) File::get($path), true);

        if (! is_array($decoded)) {
            return $fallback;
        }

        $bucket = $decoded['terminal']['greeting'][(string) $malice] ?? null;

        if (! is_array($bucket) || $bucket === []) {
            return $fallback;
        }

        $candidates = array_values(array_filter($bucket, 'is_string'));

        return $candidates[0] ?? $fallback;
    }
}
