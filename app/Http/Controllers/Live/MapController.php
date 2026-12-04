<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Museum\ExhibitRepository;
use App\Terminal\Live\Screens\MapFrame;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /live/plan/{année?}` : le plan navigable de la visite interactive (2026 par défaut).
 */
class MapController extends Controller
{
    public function __invoke(Request $request, ExhibitRepository $exhibits, ?string $year = null): Response
    {
        return MapFrame::render($request, $exhibits, $year === null ? Timeline::ARRIVAL_YEAR : (int) $year);
    }
}
