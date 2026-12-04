<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Voyage vers une année : côté web, simple redirection vers la salle.
 * Côté curl, l'écran TravelScreen (TRM-06) joue l'animation.
 */
class TravelController extends Controller
{
    public function __invoke(int $year): RedirectResponse
    {
        return to_route('museum.year', ['year' => $year]);
    }
}
