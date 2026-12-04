<?php

namespace App\Terminal\Screens;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Effects\TextGlitch;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kairo en terminal (`/mascotte`, design.md § 12) : le grand sprite et sa bulle (`terminal.greeting`),
 * humeur selon `?annee=`, puis son évolution sur la frise 2006 → 2046 et les commandes.
 */
final class MascotScreen implements Screen
{
    /**
     * Première année de chaque humeur (table de malice de resources/content/eras.json) et son visage.
     *
     * @var array<int, array{0: int, 1: string}>
     */
    private const MOODS = [
        0 => [2006, '^_^'],
        1 => [2016, '^_~'],
        2 => [2026, '¬_¬'],
        3 => [2036, 'ò_ó'],
        4 => [2042, 'Ò_Ó'],
        5 => [2046, '×_×'],
    ];

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = $this->resolveYear($request);
        $malice = $this->exhibits->maliceFor($year);
        $era = $this->exhibits->eraFor($year)->id;
        $greeting = Kairo::line('terminal.greeting', $malice, ['year' => $year])
            ?? 'Bonjour ! Je suis Kairo, votre guide dans le Musée des Réussites.';

        $lines = $malice >= 5
            ? TextGlitch::takeoverBanner($canvas)
            : Band::plain($canvas, 'KAIRO, LE GUIDE DU MUSÉE', "{$year} · malice {$malice}/5", "era{$era}", "era{$era}-on");

        $lines = [
            ...$lines,
            '',
            ...Kairo::says($canvas, $greeting, $malice, Canvas::WIDTH, 'grand'),
            '',
            ...$this->evolution($canvas, $malice),
            '',
            ...CommandList::render($canvas, [
                "La salle {$year}" => Commands::curl(['method' => 'GET', 'path' => "/annee/{$year}"]),
                'Le voyage' => Commands::curl(['method' => 'GET', 'path' => "/voyage/{$year}"]),
                'Le plan' => Commands::curl(['method' => 'GET', 'path' => '/plan']),
            ]),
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
     * « 2006 ^_^ ── 2016 ^_~ ── … ── 2046 ×_× », l'humeur de l'année en bandeau (entre crochets sans couleurs).
     *
     * @return list<string>
     */
    private function evolution(Canvas $canvas, int $malice): array
    {
        $segments = [];

        foreach (self::MOODS as $level => [$moodYear, $face]) {
            if ($level !== $malice) {
                $segments[] = $canvas->style(" {$moodYear} {$face} ", 'dim');

                continue;
            }

            $era = $this->exhibits->eraFor($moodYear)->id;
            $style = $level >= 5 ? 'bold fg:cream bg:alert' : "bold fg:era{$era}-on bg:era{$era}";
            $segments[] = $canvas->style($canvas->colors ? " {$moodYear} {$face} " : "[{$moodYear} {$face}]", $style);
        }

        return [
            $canvas->bold(' Kairo au fil du temps'),
            $canvas->center(implode($canvas->style('──', 'dim'), $segments)),
        ];
    }
}
