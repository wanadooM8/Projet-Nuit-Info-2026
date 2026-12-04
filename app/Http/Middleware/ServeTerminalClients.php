<?php

namespace App\Http\Middleware;

use App\Terminal\Fallback\ErrorScreen;
use App\Terminal\Fallback\UnavailableScreen;
use App\Terminal\Live\LiveResponse;
use App\Terminal\Screen;
use App\Terminal\TerminalClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sert le musée en texte aux terminaux (SPEC.md § 9.4).
 *
 * La route s'exécute normalement (effets de bord compris), puis la réponse d'un client terminal est
 * remplacée par l'écran `App\Terminal\Screens\{NomDeRouteEnStudly}Screen`. Middleware global : il voit
 * aussi les 404 des URL inconnues.
 *
 * Exception : `/go` (le script de la visite interactive) et `/live/*` (son protocole) ne sont jamais
 * remplacés ; une erreur sous `/live` reçoit l'image live d'erreur (`LiveResponse::guard`).
 */
class ServeTerminalClients
{
    /** @var list<string> */
    private const VARY = ['User-Agent', 'Accept'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if ($request->is('go')) {
            return $response;
        }

        if ($request->is('live', 'live/*')) {
            return LiveResponse::guard($request, $response);
        }

        if (! TerminalClient::detect($request)) {
            $response->setVary(self::VARY, false);

            return $response;
        }

        $terminalResponse = $this->renderForTerminal($request, $response);
        $terminalResponse->setVary(self::VARY, false);

        if ($terminalResponse !== $response) {
            foreach ($response->headers->getCookies() as $cookie) {
                $terminalResponse->headers->setCookie($cookie);
            }
        }

        return $terminalResponse;
    }

    private function renderForTerminal(Request $request, Response $response): Response
    {
        $screen = $this->screenFor($request, $response);

        if ($screen === null) {
            return $this->describeRedirect($response);
        }

        try {
            $rendered = $screen->render($request, $response);
        } catch (Throwable $exception) {
            report($exception);

            $failure = new Response('', Response::HTTP_INTERNAL_SERVER_ERROR);
            $rendered = (new ErrorScreen)->render($request, $failure);
            $response = $failure;
        }

        if ($rendered instanceof Response) {
            return $rendered;
        }

        return new Response($rendered, $response->getStatusCode(), [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * L'écran de la route, l'écran d'erreur, ou `null` pour une redirection sans écran dédié.
     */
    private function screenFor(Request $request, Response $response): ?Screen
    {
        if ($response->getStatusCode() >= 400) {
            return new ErrorScreen;
        }

        $screenClass = $this->screenClassFor($request->route()?->getName());

        if ($screenClass !== null) {
            return app($screenClass);
        }

        return $response->isRedirection() ? null : new UnavailableScreen;
    }

    /**
     * `museum.year` ⇒ `App\Terminal\Screens\MuseumYearScreen`, si la classe existe.
     *
     * @return class-string<Screen>|null
     */
    private function screenClassFor(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        $class = 'App\\Terminal\\Screens\\'.Str::studly(str_replace('.', ' ', $routeName)).'Screen';

        return class_exists($class) && is_subclass_of($class, Screen::class) ? $class : null;
    }

    /**
     * Une redirection reste une redirection (curl -L la suit), avec un corps lisible sans balises.
     */
    private function describeRedirect(Response $response): Response
    {
        $location = (string) $response->headers->get('Location');

        $response->setContent('→ '.$location."\n");
        $response->headers->set('Content-Type', 'text/plain; charset=utf-8');

        return $response;
    }
}
