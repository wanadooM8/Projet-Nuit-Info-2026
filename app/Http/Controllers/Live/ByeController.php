<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Live\KeyMap;
use App\Terminal\Live\LiveResponse;
use App\Terminal\Ui\Kairo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /live/au-revoir` : Kairo dit au revoir. Aucune touche : le script affiche l'image puis sort.
 */
class ByeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $canvas = Canvas::forRequest($request);

        return LiveResponse::page($request, ['Au revoir'], [
            '',
            ...array_map(
                static fn (string $line): string => '   '.$line,
                Kairo::says($canvas, 'Tu t\'en vas déjà ? Je garde les 41 salles allumées pour toi. Ton terminal est rendu tel quel, promis.', 0, 76, 'grand'),
            ),
            '',
            '   Pour revenir : '.$canvas->bold('curl -sL '.Commands::baseUrl().'/go | sh'),
        ], new KeyMap);
    }
}
