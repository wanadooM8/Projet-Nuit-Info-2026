<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * La mascotte se présente : côté web, retour à l'accueil.
 * Côté curl, l'écran MascotScreen (TRM-06) prend le relais.
 */
class MascotController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return to_route('home');
    }
}
