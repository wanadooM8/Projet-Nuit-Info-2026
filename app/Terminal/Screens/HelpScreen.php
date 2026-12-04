<?php

namespace App\Terminal\Screens;

use App\Terminal\Canvas;
use App\Terminal\Commands;
use App\Terminal\Screen;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `/aide` en terminal : chaque commande expliquée, puis les options d'affichage.
 */
final class HelpScreen implements Screen
{
    public function render(Request $request, Response $original): string
    {
        $canvas = Canvas::forRequest($request);
        $lines = ['', ...$canvas->title('Aide · Le Musée des Réussites en terminal'), ''];

        foreach (Commands::available() as $command) {
            $lines[] = '  '.$canvas->bold('▸ '.$command['summary']);
            array_push($lines, ...$canvas->wrap($command['details'], Canvas::WIDTH, '    '));
            $lines[] = '    '.$canvas->style(Commands::curl($command), 'cyan');
            $lines[] = '';
        }

        $lines[] = '  '.$canvas->bold('Options');
        $lines[] = '  '.$canvas->rule('─', Canvas::WIDTH - 4);
        array_push(
            $lines,
            ...$canvas->wrap('?nocolor : texte sans couleurs (ou variable NO_COLOR côté serveur).', Canvas::WIDTH, '    '),
            ...$canvas->wrap('?format=html : la version web, même depuis curl ; ?format=txt : la version texte, même depuis un navigateur.', Canvas::WIDTH, '    '),
            ...$canvas->wrap('-L suit les redirections : garde-le dans tes commandes curl.', Canvas::WIDTH, '    '),
        );
        $lines[] = '';

        return $canvas->render($lines);
    }
}
