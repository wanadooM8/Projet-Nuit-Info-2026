<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use App\Models\ExhibitVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Vote ♥ pour l'objet d'une année : un vote par visiteur (session) et par année.
 */
class VoteController extends Controller implements HasMiddleware
{
    public const SESSION_KEY = 'voted_years';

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
        return array_values(array_map('intval', (array) $request->session()->get(self::SESSION_KEY, [])));
    }

    public function __invoke(Request $request, int $year): JsonResponse|RedirectResponse
    {
        $alreadyVoted = in_array($year, self::votedYears($request), true);

        $count = $alreadyVoted
            ? (int) (ExhibitVote::query()->where('year', $year)->value('count') ?? 0)
            : ExhibitVote::cast($year);

        if (! $alreadyVoted) {
            $request->session()->push(self::SESSION_KEY, $year);
        }

        if ($request->expectsJson()) {
            return response()->json(
                ['year' => $year, 'count' => $count, 'voted' => true],
                $alreadyVoted ? 409 : 200,
            );
        }

        return back();
    }
}
