<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Museum\ExhibitRepository;
use App\Museum\VoteRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Symfony\Component\HttpFoundation\Response;

/**
 * `POST /live/annee/{year}/vote` (`live.vote`) : le ♥ de la visite live, même compteur, même règle
 * (un vote par session et par année) et même limite que `museum.vote`. Répond 303 vers la salle
 * (le script `/go` suit avec `curl -L`), où le ♥ se remplit ; « déjà voté » si c'était déjà fait.
 */
class VoteController extends Controller implements HasMiddleware
{
    public function __construct(private readonly VoteRecorder $votes) {}

    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [new Middleware('throttle:20,1')];
    }

    public function __invoke(Request $request, int $year): RedirectResponse
    {
        abort_if($year < ExhibitRepository::MIN_YEAR || $year > ExhibitRepository::MAX_YEAR, Response::HTTP_NOT_FOUND);

        $alreadyVoted = $this->votes->record($request->session(), $year)['alreadyVoted'];

        return redirect()->to("/live/annee/{$year}/objet".($alreadyVoted ? '?deja=1' : ''), Response::HTTP_SEE_OTHER);
    }
}
