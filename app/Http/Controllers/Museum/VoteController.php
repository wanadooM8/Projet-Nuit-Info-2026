<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use App\Museum\VoteRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Vote ♥ pour l'objet d'une année : un vote par visiteur (session) et par année (`VoteRecorder`,
 * commun avec la visite live).
 */
class VoteController extends Controller implements HasMiddleware
{
    public const SESSION_KEY = VoteRecorder::SESSION_KEY;

    public function __construct(private readonly VoteRecorder $votes) {}

    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [new Middleware('throttle:20,1')];
    }

    /**
     * Années déjà votées par ce visiteur.
     *
     * @return list<int>
     */
    public static function votedYears(Request $request): array
    {
        return app(VoteRecorder::class)->votedYears($request->session());
    }

    public function __invoke(Request $request, int $year): JsonResponse|RedirectResponse
    {
        ['count' => $count, 'alreadyVoted' => $alreadyVoted] = $this->votes->record($request->session(), $year);

        if ($request->expectsJson()) {
            return response()->json(
                ['year' => $year, 'count' => $count, 'voted' => true],
                $alreadyVoted ? 409 : 200,
            );
        }

        return back();
    }
}
