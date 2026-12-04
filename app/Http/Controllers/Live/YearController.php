<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Museum\ExhibitRepository;
use App\Museum\VoteRecorder;
use App\Terminal\Canvas;
use App\Terminal\Live\Frame;
use App\Terminal\Live\KeyMap;
use App\Terminal\Live\LiveResponse;
use App\Terminal\Live\Presence;
use App\Terminal\Live\Screens\YearFrame;
use App\Terminal\Live\Transition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `GET /live/annee/{year}/{onglet?}` (`live.year`) : la salle live à onglets (spec live § 6).
 *
 * ← → changent d'année (avec une transition animée, sauf en calme), 1–4 et ↑↓ changent d'onglet,
 * j/k font défiler un onglet trop long (`?ligne=`). 2046 s'affiche simplement : la finale, c'est TRM-28.
 */
class YearController extends Controller
{
    public function __construct(
        private readonly ExhibitRepository $exhibits,
        private readonly YearFrame $frame,
        private readonly VoteRecorder $votes,
    ) {}

    public function __invoke(Request $request, int $year, ?string $onglet = null): Response
    {
        abort_if($year < ExhibitRepository::MIN_YEAR || $year > ExhibitRepository::MAX_YEAR, Response::HTTP_NOT_FOUND);

        $tab = $onglet ?? 'objet';
        $exhibit = $this->exhibits->find($year);
        $era = $this->exhibits->eraFor($year)->id;
        $malice = $this->exhibits->maliceFor($year);
        $canvas = Canvas::forRequest($request);
        [$cols, $lines] = LiveResponse::size($request);
        $cols = min(Frame::MAX_COLS, max(Frame::MIN_COLS, $cols));
        $height = max(1, min(Frame::MAX_LINES, $lines) - Frame::CHROME_LINES);

        $voted = $this->votes->hasVoted($request->session(), $year);
        $votes = $this->votes->count($year);
        $presence = Presence::label(Presence::touch($request, $year));
        $content = $this->frame->content($canvas, $exhibit, $tab, $era, $malice, $cols, $votes, $voted);

        if ($request->query->has('deja')) {
            $content = [$canvas->style('   Déjà voté : un seul ♥ par salle et par visiteur.', 'bold fg:love'), ...$content];
        }
        $scrollStep = max(1, $height - 1);
        $maxOffset = max(0, count($content) - $height);
        $offset = max(0, min((int) $request->query('ligne', '0'), $maxOffset));
        $path = "/live/annee/{$year}/{$tab}";

        if (count($content) > $height) {
            $content = [
                ...array_slice($content, $offset, $height - 1),
                $canvas->style($offset < $maxOffset ? '   … suite : j' : '   (fin) · k remonte', 'dim'),
            ];
        }

        $keys = $this->keys($year, $tab, $path, $offset, $scrollStep, $offset < $maxOffset);

        $page = LiveResponse::page($request, ['Salle '.$year, YearFrame::TABS[$tab]], $content, $keys, [
            'tabs' => $this->frame->tabs($canvas, $tab, $era),
            'era' => $era,
            'input' => Route::has('live.command') ? '/live/commande?depuis='.$path : null,
            'presence' => $presence,
            'etag' => md5(implode('|', [$path, $offset, $cols, $lines, $votes, (int) $voted, $presence])),
        ]);

        $from = $this->previousYear($request, $year);

        if ($from === null || $page->getStatusCode() !== Response::HTTP_OK || LiveResponse::isCalm($request)) {
            return $page;
        }

        $frames = Transition::frames($canvas, $cols, min(Frame::MAX_LINES, $lines), $from, $year, $era, $malice);
        $delayUs = app()->runningUnitTests() ? 0 : Transition::FRAME_DELAY_US;
        $body = (string) $page->getContent();

        return new StreamedResponse(static function () use ($frames, $body, $delayUs): void {
            foreach ($frames as $frame) {
                echo $frame;
                self::flush();

                if ($delayUs > 0) {
                    usleep($delayUs);
                }
            }

            echo $body;
            self::flush();
        }, Response::HTTP_OK, $page->headers->all());
    }

    /**
     * Les touches de la salle (une seule liste pour `X-Musee-Keys` et la barre du bas) : années,
     * défilement, aide et sortie d'abord (la barre est rognée à droite en 80 colonnes), puis les onglets,
     * dont les numéros sont aussi sur la ligne des onglets.
     */
    private function keys(int $year, string $tab, string $path, int $offset, int $scrollStep, bool $hasMore): KeyMap
    {
        $keys = new KeyMap;
        $tabs = array_keys(YearFrame::TABS);
        $position = (int) array_search($tab, $tabs, true);

        if ($year > ExhibitRepository::MIN_YEAR) {
            $keys->get('left', '/live/annee/'.($year - 1).'/'.$tab, (string) ($year - 1));
        }

        if ($year < ExhibitRepository::MAX_YEAR) {
            $keys->get('right', '/live/annee/'.($year + 1).'/'.$tab, (string) ($year + 1));
        }

        if ($hasMore) {
            $keys->get('j', $path.'?ligne='.($offset + $scrollStep), 'suite');
        }

        if ($offset > 0) {
            $keys->get('k', $path.'?ligne='.max(0, $offset - $scrollStep), 'haut');
        }

        if (Route::has('live.vote')) {
            $keys->post('v', "/live/annee/{$year}/vote", '♥ voter');
        }

        if (Route::has('live.map')) {
            $keys->get('m', '/live/plan/'.$year, 'plan');
        }

        $keys->get('?', '/live/aide', 'aide')
            ->quit()
            ->get('up', "/live/annee/{$year}/".$tabs[($position + count($tabs) - 1) % count($tabs)], '')
            ->get('down', "/live/annee/{$year}/".$tabs[($position + 1) % count($tabs)], 'onglets');

        foreach ($tabs as $index => $tabName) {
            $keys->get((string) ($index + 1), "/live/annee/{$year}/{$tabName}", '');
        }

        return $keys;
    }

    /**
     * L'année d'où l'on vient quand la touche était ← ou → (pour la transition), sinon `null`.
     */
    private function previousYear(Request $request, int $year): ?int
    {
        return match ($request->headers->get('X-Musee-Touche')) {
            'left' => $year < ExhibitRepository::MAX_YEAR ? $year + 1 : null,
            'right' => $year > ExhibitRepository::MIN_YEAR ? $year - 1 : null,
            default => null,
        };
    }

    private static function flush(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }
}
