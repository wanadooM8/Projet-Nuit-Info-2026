<?php

namespace App\Terminal\Screens;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Effects\TextGlitch;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Voyage temporel animé en terminal (`/voyage/{year}`), suivi de la salle demandée.
 */
final class TravelScreen implements Screen
{
    private const FRAME_DELAY_US = 120_000;

    public function __construct(
        private readonly ExhibitRepository $exhibits,
        private readonly MuseumYearScreen $yearScreen,
    ) {}

    public function render(Request $request, Response $original): Response
    {
        $canvas = Canvas::forRequest($request);
        $year = (int) $request->route('year');
        $malice = $this->exhibits->maliceFor($year);
        $useAnsi = $request->query('nocolor') === null && getenv('NO_COLOR') === false;

        $frames = $this->frames($canvas, $year);
        $room = $this->yearScreen->render($request, $original);

        if ($malice >= 4) {
            $room = TextGlitch::corrupt($room, $malice, $year);
        }

        if ($malice >= 5) {
            $banner = $canvas->render(TextGlitch::takeoverBanner($canvas));
            $room = $banner.$room;
        }

        $delayUs = app()->runningUnitTests() ? 0 : self::FRAME_DELAY_US;

        return new StreamedResponse(function () use ($frames, $room, $useAnsi, $delayUs): void {
            foreach ($frames as $frame) {
                if ($useAnsi) {
                    echo "\e[2J\e[H";
                }

                echo $frame."\n";

                if (ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();

                if ($delayUs > 0) {
                    usleep($delayUs);
                }
            }

            if ($useAnsi) {
                echo "\e[2J\e[H";
            }

            echo $room;

            if (ob_get_level() > 0) {
                @ob_flush();
            }

            flush();
        }, Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * @return list<string>
     */
    private function frames(Canvas $canvas, int $year): array
    {
        $steps = [
            ['2026 → ···', 'cyan', '[▓▓░░░░░░░░] 25%'],
            ['2026 → ·····', 'yellow', '[▓▓▓▓▓░░░░░] 50%'],
            ["2026 → {$year}", 'magenta', '[▓▓▓▓▓▓▓▓░░] 80%'],
            ["Arrivée : {$year}", 'green', '[▓▓▓▓▓▓▓▓▓▓] 100%'],
        ];

        $frames = [];

        foreach ($steps as [$label, $color, $bar]) {
            $frames[] = $canvas->render([
                '',
                $canvas->title('VOYAGE TEMPOREL'),
                '',
                $canvas->center($canvas->style($label, 'bold '.$color)),
                $canvas->center($canvas->style($bar, $color)),
                '',
            ]);
        }

        return $frames;
    }
}
