<?php

namespace App\Terminal\Screens;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\BigDigits;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Voyage temporel en terminal (`/voyage/{year}`, design.md § 12) : un tunnel de lignes qui
 * apparaissent une à une (une année traversée par ligne, aux couleurs de son époque), l'année
 * d'arrivée en grands chiffres, puis la salle (`MuseumYearScreen`).
 *
 * Aucune séquence de curseur ni d'effacement : en direct c'est animé, dans une copie enregistrée
 * c'est l'affiche du trajet. Dès la malice 4, les murs du tunnel se cassent et virent au rouge
 * `alert` ; en 2046, Kairo prend le terminal. Le texte de la salle reste intact.
 */
final class TravelScreen implements Screen
{
    /** Pause entre deux lignes de l'animation (≈ 70 ms, < 3 s au total). */
    private const LINE_DELAY_US = 70_000;

    /** Le visiteur part toujours de son année d'arrivée (SPEC.md § 1). */
    private const DEPARTURE_YEAR = Timeline::ARRIVAL_YEAR;

    /** Au-delà de 15 années d'écart, le tunnel en montre 15, échantillonnées. */
    private const MAX_STEPS = 15;

    private const WALL_LEFT = '░▒▓█';

    private const WALL_RIGHT = '█▓▒░';

    /** Largeur minimale du tunnel entre ses murs (l'année et une marge). */
    private const MIN_OPENING = 6;

    /**
     * Teinte des murs par époque (posée sur le fond `eraN`) : l'accent le plus lisible sur ce fond.
     *
     * @var array<int, string>
     */
    private const WALL_ACCENTS = [1 => 'accent', 2 => 'accent', 3 => 'accent2', 4 => 'accent2'];

    public function __construct(
        private readonly ExhibitRepository $exhibits,
        private readonly MuseumYearScreen $yearScreen,
    ) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');
        $malice = $this->exhibits->maliceFor($year);
        $era = $this->exhibits->eraFor($year)->id;
        $digitsStyle = $malice >= 5 ? 'bold fg:cream bg:alert' : "bold fg:era{$era}-on bg:era{$era}";

        $animation = [
            ...Band::plain($canvas, 'VOYAGE TEMPOREL · '.self::DEPARTURE_YEAR.' → '.$year, Band::dial($era)),
            '',
            ...$this->tunnel($canvas, $year),
            '',
            ...array_map(
                static fn (string $line): string => $canvas->center($line),
                BigDigits::render($canvas, (string) $year, $digitsStyle, 1),
            ),
            '',
        ];

        if ($malice >= 5) {
            $warning = Kairo::line('terminal.greeting', $malice, ['year' => $year]) ?? 'Le musée, c\'est moi qui le guide désormais.';

            $animation = [...$animation, ...TextGlitch::takeoverBanner($canvas), '', ...Kairo::says($canvas, $warning, $malice), ''];
        }

        $frames = array_map(static fn (string $line): string => $canvas->render([$line]), $animation);
        $room = $this->yearScreen->render($request, $original);
        $delayUs = app()->runningUnitTests() ? 0 : self::LINE_DELAY_US;

        return new StreamedResponse(function () use ($frames, $room, $delayUs): void {
            foreach ($frames as $frame) {
                echo $frame;
                self::flush();

                if ($delayUs > 0) {
                    usleep($delayUs);
                }
            }

            echo $room;
            self::flush();
        }, Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Le tunnel : une ligne par année traversée, de plus en plus large (il s'ouvre vers le visiteur).
     *
     * @return list<string>
     */
    private function tunnel(Canvas $canvas, int $year): array
    {
        $years = $this->steps($year);
        $walls = Canvas::width(self::WALL_LEFT.self::WALL_RIGHT);
        $growth = count($years) > 1
            ? min(4, intdiv(Canvas::WIDTH - 2 - $walls - self::MIN_OPENING, count($years) - 1))
            : 0;
        $lines = [];

        foreach ($years as $index => $stepYear) {
            $era = $this->exhibits->eraFor($stepYear)->id;
            $malice = $this->exhibits->maliceFor($stepYear);
            $style = $malice >= 4 ? 'fg:cream bg:alert' : "fg:era{$era}-".self::WALL_ACCENTS[$era]." bg:era{$era}";
            $left = TextGlitch::corrupt(self::WALL_LEFT, $malice, $stepYear);
            $right = TextGlitch::corrupt(self::WALL_RIGHT, $malice, $stepYear * 7);
            $opening = mb_str_pad((string) $stepYear, self::MIN_OPENING + $growth * $index, ' ', STR_PAD_BOTH);

            $lines[] = $canvas->center($canvas->style($left, $style).$canvas->bold($opening).$canvas->style($right, $style));
        }

        return $lines;
    }

    /**
     * Années traversées depuis 2026 (exclue) jusqu'à l'arrivée (incluse), 15 au plus.
     *
     * @return list<int>
     */
    private function steps(int $year): array
    {
        $distance = abs($year - self::DEPARTURE_YEAR);

        if ($distance === 0) {
            return [$year];
        }

        $direction = $year > self::DEPARTURE_YEAR ? 1 : -1;
        $count = min($distance, self::MAX_STEPS);
        $years = [];

        for ($step = 1; $step <= $count; $step++) {
            $years[] = self::DEPARTURE_YEAR + $direction * (int) round($step * $distance / $count);
        }

        return array_values(array_unique($years));
    }

    private static function flush(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }
}
