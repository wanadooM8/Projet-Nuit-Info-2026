<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use App\Museum\Era;
use App\Museum\Exhibit;
use App\Museum\ExhibitRepository;
use Inertia\Response;

/**
 * Le plan accessible du musée (`/plan`) : les 41 salles groupées par époque,
 * alternative textuelle complète au couloir (SPEC.md § 2).
 */
class MapController extends Controller
{
    public function __construct(private readonly ExhibitRepository $exhibits) {}

    public function __invoke(): Response
    {
        return inertia('museum/map', [
            'eras' => array_values(array_map(
                fn (Era $era): array => [
                    'id' => $era->id,
                    'name' => $era->name,
                    'start_year' => $era->startYear,
                    'end_year' => $era->endYear,
                    'exhibits' => array_values(array_map(
                        fn (Exhibit $exhibit): array => [
                            'year' => $exhibit->year,
                            'title' => $exhibit->title,
                            'tagline' => $exhibit->tagline,
                            'kind' => $exhibit->kind,
                            'placeholder' => $exhibit->isPlaceholder,
                        ],
                        $this->exhibits->forEra($era->id),
                    )),
                ],
                $this->exhibits->eras(),
            )),
        ]);
    }
}
