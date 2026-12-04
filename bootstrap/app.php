<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ServeTerminalClients;
use App\Terminal\TerminalClient;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ServeTerminalClients::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * Pages d'erreur thématisées (MUS-11) : rendues par Inertia dans le décor du musée,
         * avec les données partagées. Les terminaux gardent leur écran texte (SPEC.md § 9.4).
         */
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $request = $response->request;
            $wantsJson = ! $request->hasHeader('X-Inertia') && ($request->is('api/*') || $request->expectsJson());

            if ($wantsJson || TerminalClient::detect($request)) {
                return null;
            }

            if (in_array($response->statusCode(), [403, 404, 419, 429, 500, 503], true)) {
                return $response->render('errors/error', [
                    'status' => $response->statusCode(),
                ])->withSharedData();
            }

            return null;
        });
    })->create();

$app->bind(PreventRequestForgery::class, fn (Application $app): PreventRequestForgery => new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
{
    /**
     * Exempte de CSRF uniquement les clients en ligne de commande (SPEC.md § 9.4).
     *
     * @param  Request  $request
     */
    protected function inExceptArray($request): bool
    {
        if (TerminalClient::detect($request)) {
            return true;
        }

        return parent::inExceptArray($request);
    }
});

return $app;
