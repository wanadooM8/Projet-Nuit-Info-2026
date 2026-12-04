<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Terminal\Commands;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /go` : le script POSIX de la visite interactive (`curl -sL …/go | sh`), servi en texte à tous,
 * navigateur compris, pour qu'on puisse le lire avant de l'exécuter. `?calme` : sans animation ni bip.
 */
class ScriptController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $script = strtr((string) file_get_contents(resource_path('terminal/go.sh')), [
            '__MUSEE_BASE__' => Commands::baseUrl(),
            '__MUSEE_CALME__' => $request->query->has('calme') ? '1' : '0',
        ]);

        return new Response($script, Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
