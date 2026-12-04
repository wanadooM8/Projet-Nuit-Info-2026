<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Live\KeyMap;
use App\Terminal\Live\LiveResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /live/aide` : le mode d'emploi de la visite interactive (sert aussi `/live` en attendant l'accueil animé).
 */
class HelpController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $canvas = Canvas::forRequest($request);
        $base = Commands::baseUrl();
        $keys = (new KeyMap)->get('m', '/live/plan', 'plan')->get('?', '/live/aide', 'aide')->quit();

        $section = static fn (string $title): string => '  '.$canvas->style(' '.$title.' ', 'bold fg:ink bg:cream');
        $row = static fn (string $key, string $text): string => '    '.$canvas->bold(str_pad($key, 9)).$text;

        return LiveResponse::page($request, ['Aide'], [
            $section('Visiter au clavier'),
            '',
            $row('touches', 'celles de chaque écran sont écrites dans la barre du bas'),
            $row(':', 'taper une commande quand l\'écran le propose (aller 2031, plan…)'),
            $row('q', 'quitter : ton terminal est rendu tel qu\'il était'),
            $row('Ctrl+C', 'quitter aussi, à tout moment, sans rien casser'),
            '',
            $section('Confort'),
            '',
            $row('calme', 'sans animation ni bip : curl -sL '.$base.'/go?calme | sh'),
            $row('taille', 'au moins 80 × 24 ; l\'écran suit ta fenêtre si tu l\'agrandis'),
            $row('pause', 'sans touche pendant 2 minutes, Kairo te dit au revoir'),
            '',
            $section('Sans le mode interactif'),
            '',
            '    '.$canvas->style('curl -sL '.$base, 'dim').'   l\'accueil texte, une commande par salle',
        ], $keys);
    }
}
