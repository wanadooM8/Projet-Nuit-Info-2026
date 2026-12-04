<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use App\Models\ExhibitVote;
use App\Museum\ExhibitRepository;
use App\Shop\Catalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Le couloir du musée : 41 salles, une par année (MUS-01).
 */
class CorridorController extends Controller
{
    public const ARRIVAL_YEAR = 2026;

    public function __construct(
        private readonly ExhibitRepository $exhibits,
        private readonly Catalog $catalog,
    ) {}

    public function home(Request $request): Response
    {
        return $this->show($request, self::ARRIVAL_YEAR);
    }

    public function show(Request $request, int $year): Response
    {
        abort_unless(
            $year >= ExhibitRepository::MIN_YEAR && $year <= ExhibitRepository::MAX_YEAR,
            404,
        );

        return inertia('museum/corridor', [
            'currentYear' => $year,
            'exhibits' => array_values(array_map(
                fn ($exhibit): array => [
                    'year' => $exhibit->year,
                    'slug' => $exhibit->slug,
                    'title' => $exhibit->title,
                    'tagline' => $exhibit->tagline,
                    'kind' => $exhibit->kind,
                    'era' => $this->exhibits->eraFor($exhibit->year)->id,
                    'emoji' => $exhibit->emoji,
                    'image_alt' => $exhibit->imageAlt,
                ],
                $this->exhibits->all(),
            )),
            'votes' => (object) ExhibitVote::countsByYear(),
            'votedYears' => VoteController::votedYears($request),
            'eras' => array_map(
                fn ($era): array => $era->toArray(),
                array_values($this->exhibits->eras()),
            ),
            'exhibitDetail' => Inertia::optional(function () use ($request, $year): array {
                $detailYear = $request->integer('detail', $year);

                abort_unless(
                    $detailYear >= ExhibitRepository::MIN_YEAR && $detailYear <= ExhibitRepository::MAX_YEAR,
                    404,
                );

                $exhibit = $this->exhibits->find($detailYear);

                return [
                    ...$exhibit->toArray(),
                    'era' => $this->exhibits->eraFor($detailYear)->id,
                    'malice' => $this->exhibits->maliceFor($detailYear),
                    'replica' => $this->catalog->replicaFor($detailYear),
                ];
            }),
        ]);
    }
}
