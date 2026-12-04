<?php

namespace App\Terminal\Fallback;

use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use App\Terminal\Ui\Band;
use App\Terminal\Ui\CommandList;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Sticker;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran servi en terminal pour une page qui n'a pas encore sa version texte (ex. `/boutique`) : même
 * style que les erreurs, l'adresse à ouvrir dans un navigateur, et de quoi continuer la visite en texte.
 *
 * Construit sans conteneur par le middleware (`new UnavailableScreen`) : composants statiques uniquement.
 *
 * `/boutique` sans couleurs :
 *
 * ```text
 *  Pas encore disponible en terminal           Le Musée des Réussites · 2006 → 2046
 * ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 *
 * ┌─ Dans un navigateur ──────────────────────────────────────────────────────┐
 * │ Cette page n'est pas encore ouverte aux terminaux. Elle t'attend ici :    │░
 * │ https://projet-nuit-info.alwaysdata.net/boutique                          │░
 * └───────────────────────────────────────────────────────────────────────────┘░
 *  ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
 * …Kairo (petit) et sa bulle…
 *   Accueil  curl -sL https://projet-nuit-info.alwaysdata.net
 *   Aide     curl -sL https://projet-nuit-info.alwaysdata.net/aide
 * ```
 */
final class UnavailableScreen implements Screen
{
    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $base = Commands::baseUrl();
        $address = $base.'/'.ltrim($request->path(), '/');

        return $canvas->render([
            ...Band::plain($canvas, 'Pas encore disponible en terminal', 'Le Musée des Réussites · 2006 → 2046', 'ink', 'cream'),
            '',
            ...Sticker::text($canvas, [
                'Cette page n\'est pas encore ouverte aux terminaux. Elle t\'attend ici :',
                rtrim($address, '/'),
            ], 'Dans un navigateur'),
            '',
            ...Kairo::says($canvas, 'Celle-ci, je la garde pour les navigateurs. Tout le reste du musée se visite en texte.', 0),
            '',
            ...CommandList::render($canvas, [
                'Accueil' => "curl -sL {$base}",
                'Aide' => "curl -sL {$base}/aide",
            ]),
            '',
        ]);
    }
}
