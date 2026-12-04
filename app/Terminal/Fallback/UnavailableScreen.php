<?php

namespace App\Terminal\Fallback;

use App\Terminal\Canvas;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Écran servi en terminal pour une page qui n'a pas encore sa version texte.
 */
final class UnavailableScreen implements Screen
{
    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $root = $request->root();

        return $canvas->render([
            '',
            $canvas->title('Le Musée des Réussites · 2006 → 2046'),
            '',
            $canvas->box(
                'Cette salle n\'est pas encore ouverte aux terminaux. Ouvre-la dans un navigateur, '
                .'ou continue la visite en texte :',
                'Pas encore disponible en terminal',
            ),
            '',
            '  '.$canvas->style('curl -sL '.$root, 'cyan'),
            '  '.$canvas->style('curl -sL '.$root.'/aide', 'cyan'),
            '',
        ]);
    }
}
