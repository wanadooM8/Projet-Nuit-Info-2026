<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Terminal\Canvas;
use App\Terminal\Live\CommandInterpreter;
use App\Terminal\Live\Frame;
use App\Terminal\Live\KeyMap;
use App\Terminal\Live\LiveResponse;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `POST /live/commande?depuis=/live/…` (champ `q`) : une phrase tapée après `:`. Navigation ⇒ redirection
 * 303 vers la page live (curl la suit en GET) ; sinon une image où Kairo répond, `Entrée` ramène d'où l'on vient.
 */
class CommandController extends Controller
{
    public function __invoke(Request $request, CommandInterpreter $interpreter): Response
    {
        $from = $this->from($request);
        $input = (string) $request->input('q', '');
        $result = $interpreter->interpret($input, $from);

        if (isset($result['redirect'])) {
            return (new RedirectResponse($result['redirect'], Response::HTTP_SEE_OTHER))->setContent('');
        }

        $canvas = Canvas::forRequest($request);
        $year = CommandInterpreter::yearOf($from) ?? Timeline::ARRIVAL_YEAR;
        $keys = (new KeyMap)
            ->get('enter', $from, 'retour')
            ->get('m', "/live/plan/{$year}", 'plan')
            ->get('?', '/live/aide', 'aide')
            ->quit();

        $echo = '   '.$canvas->style('musée> '.$canvas->fit(Canvas::sanitize(strtr($input, ['<' => '«', '>' => '»'])), 60), 'dim');

        $output = array_map(static fn (string $line): string => '   '.$line, $result['lines']);
        $bubble = Kairo::says($canvas, $result['kairo'], $result['malice'], 76);
        $room = LiveResponse::size($request)[1] - Frame::CHROME_LINES - 3 - count($output);
        $kairo = count($bubble) <= $room
            ? array_map(static fn (string $line): string => '   '.$line, $bubble)
            : ['   '.$canvas->bold(Kairo::label($result['malice'])).' : '.$result['kairo']];

        return LiveResponse::page($request, ['Kairo'], [
            $echo,
            '',
            ...$output,
            ...($output === [] ? [] : ['']),
            ...$kairo,
        ], $keys, ['input' => '/live/commande?depuis='.rawurlencode($from)]);
    }

    /**
     * La page d'où vient la phrase : un chemin `/live/…` sûr, sinon `/live`.
     */
    private function from(Request $request): string
    {
        $from = (string) $request->query('depuis', '/live');

        return preg_match('#^/live(?:/[a-z0-9/-]*)?$#', $from) === 1 ? $from : '/live';
    }
}
