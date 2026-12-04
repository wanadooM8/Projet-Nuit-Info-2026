<?php

namespace App\Terminal;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran texte servi à un client terminal à la place de la réponse web.
 *
 * Convention : la route nommée `museum.year` est servie par `App\Terminal\Screens\MuseumYearScreen`.
 * Créer la classe suffit, aucun registre (SPEC.md § 9.4).
 */
interface Screen
{
    /**
     * Rend l'écran. Une chaîne est servie en `text/plain; charset=utf-8` avec le statut de la réponse web.
     *
     * @param  Response  $original  la réponse web produite par la route (effets de bord déjà faits)
     */
    public function render(Request $request, Response $original): string|Response;
}
