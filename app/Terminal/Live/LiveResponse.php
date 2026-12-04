<?php

namespace App\Terminal\Live;

use App\Museum\ExhibitRepository;
use App\Terminal\Canvas;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Timeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Réponses du protocole live (docs/superpowers/specs/2026-12-04-curl-live-design.md § 5, SPEC.md § 9.4).
 *
 * Le script `/go` envoie la taille du terminal (`X-Musee-Cols`, `X-Musee-Lines`, bornées à 80–120 × 24–60),
 * `X-Musee-Touche` (la touche qui a mené ici), `X-Musee-Calme: 1` (sans animation ni bip) et, pour
 * un rafraîchissement, `X-Musee-If: <etag>`. La réponse porte une image (`Frame`) et les en-têtes
 * `X-Musee-Keys`, `X-Musee-Input` (où partent les phrases tapées après `:`), `X-Musee-Refresh` (secondes)
 * et `X-Musee-Etag` ; **204** sans corps si l'image n'a pas changé depuis `X-Musee-If`.
 */
final class LiveResponse
{
    public const REFRESH_SECONDS = 10;

    /**
     * Une page live complète dans le cadre commun ; « Agrandis ta fenêtre » si le terminal est trop petit.
     *
     * @param  list<string>  $breadcrumb
     * @param  list<string>  $content
     *                                 `X-Musee-Input` vaut `/live/commande?depuis=<cette page>` sauf si `input` est donné (`null` : pas de `:`).
     * @param  array{tabs?: string|null, era?: int|null, presence?: string, input?: string|null, etag?: string|null, status?: int}  $options
     */
    public static function page(Request $request, array $breadcrumb, array $content, KeyMap $keys, array $options = []): Response
    {
        [$cols, $lines] = self::size($request);

        if ($cols < Frame::MIN_COLS || $lines < Frame::MIN_LINES) {
            return self::tooSmall($request, $cols, $lines);
        }

        $cols = min(Frame::MAX_COLS, $cols);
        $lines = min(Frame::MAX_LINES, $lines);
        $canvas = Canvas::forRequest($request);
        $input = array_key_exists('input', $options) ? $options['input'] : self::commandInput($request);

        if ($input !== null) {
            $keys = (clone $keys)->hint(':', 'parler');
        }

        if (Konami::record($request)) {
            $year = CommandInterpreter::yearOf('/'.$request->path()) ?? Timeline::ARRIVAL_YEAR;
            $content = [...Konami::reaction($canvas, app(ExhibitRepository::class)->maliceFor($year)), '', ...$content];
        }

        $image = Frame::render(
            $canvas,
            $cols,
            $lines,
            $breadcrumb,
            $content,
            $keys,
            $options['tabs'] ?? null,
            $options['era'] ?? null,
            $options['presence'] ?? '',
        );

        return self::image($request, $image, $keys, $input, $options['etag'] ?? null, $options['status'] ?? Response::HTTP_OK);
    }

    /**
     * Où partent les phrases tapées après `:` depuis cette page (`/live/commande?depuis=…`), si la route existe.
     */
    public static function commandInput(Request $request): ?string
    {
        if (! Route::has('live.command') || $request->is('live/commande')) {
            return null;
        }

        return '/live/commande?depuis='.rawurlencode('/'.ltrim($request->path(), '/'));
    }

    /**
     * Envoie une image déjà prête, avec les en-têtes du protocole ; 204 si `X-Musee-If` vaut l'etag.
     *
     * L'etag par défaut est l'empreinte de l'image ; un écran au contenu tiré au hasard passe le sien
     * (votes, présence…) pour que le rafraîchissement ne redessine que ce qui a vraiment changé.
     */
    public static function image(Request $request, string $body, KeyMap $keys, ?string $input = null, ?string $etag = null, int $status = Response::HTTP_OK): Response
    {
        $etag ??= md5($body);
        $headers = [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Musee-Keys' => $keys->header(),
            'X-Musee-Refresh' => (string) self::REFRESH_SECONDS,
            'X-Musee-Etag' => $etag,
        ];

        if ($input !== null) {
            $headers['X-Musee-Input'] = $input;
        }

        if ($status === Response::HTTP_OK && $request->headers->get('X-Musee-If') === $etag) {
            return new Response('', Response::HTTP_NO_CONTENT, $headers);
        }

        return new Response($body, $status, $headers);
    }

    /**
     * L'image d'erreur live (« Oups ») : `r` rejoue la dernière requête, `q` quitte. Jamais l'écran classique.
     */
    public static function error(Request $request, int $status): Response
    {
        $canvas = Canvas::forRequest($request);
        $keys = (new KeyMap)->retry()->quit();
        $message = $status === Response::HTTP_NOT_FOUND
            ? 'Cette page du musée n\'existe pas (ou pas encore).'
            : 'Le musée a trébuché ('.$status.'). Réessaie dans un instant.';

        return self::page($request, ['Oups'], [
            '',
            '   '.$canvas->bold('Oups ! ').$message,
            '',
            ...array_map(
                static fn (string $line): string => '   '.$line,
                Kairo::says($canvas, 'Appuie sur r pour réessayer, ou sur q pour quitter : ton terminal sera rendu intact.', 0, 76),
            ),
        ], $keys, ['status' => $status]);
    }

    /**
     * Terminal plus petit que 80 × 24 : une image à la taille réelle, jamais une image qui déborde.
     */
    public static function tooSmall(Request $request, int $cols, int $lines): Response
    {
        $canvas = Canvas::forRequest($request);
        $keys = (new KeyMap)->retry()->quit();
        $cols = max(1, $cols);
        $text = [
            ...$canvas->wrap(
                "Agrandis ta fenêtre (actuellement {$cols}×{$lines}, il faut ".Frame::MIN_COLS.'×'.Frame::MIN_LINES.').',
                $cols,
            ),
            ...$canvas->wrap('r réessayer · q quitter', $cols),
        ];
        $rows = array_slice($text, 0, max(1, $lines));
        $rows = array_map(static fn (string $row): string => $canvas->fit($row, max(1, $cols - 1)), $rows);

        return self::image($request, Frame::CLEAR.implode("\n", $rows), $keys);
    }

    /**
     * Taille annoncée par le script (`X-Musee-Cols`, `X-Musee-Lines`), 80 × 24 sinon.
     *
     * @return array{0: int, 1: int}
     */
    public static function size(Request $request): array
    {
        $cols = (int) $request->headers->get('X-Musee-Cols', (string) Frame::MIN_COLS);
        $lines = (int) $request->headers->get('X-Musee-Lines', (string) Frame::MIN_LINES);

        return [$cols > 0 ? $cols : Frame::MIN_COLS, $lines > 0 ? $lines : Frame::MIN_LINES];
    }

    public static function isCalm(Request $request): bool
    {
        return $request->headers->get('X-Musee-Calme') === '1';
    }

    /**
     * Garde du middleware : une erreur sous `/live` reçoit l'image live d'erreur, jamais l'écran classique.
     */
    public static function guard(Request $request, Response $response): Response
    {
        $status = $response->getStatusCode();

        if ($status < Response::HTTP_BAD_REQUEST || $response->headers->has('X-Musee-Keys')) {
            return $response;
        }

        try {
            return self::error($request, $status);
        } catch (Throwable $exception) {
            report($exception);

            return new Response(Frame::CLEAR."Oups ({$status}). r : réessayer   q : quitter", $status, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'X-Musee-Keys' => (new KeyMap)->retry()->quit()->header(),
            ]);
        }
    }
}
