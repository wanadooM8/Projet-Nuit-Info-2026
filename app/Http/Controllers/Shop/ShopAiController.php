<?php

namespace App\Http\Controllers\Shop;

use App\Ai\MascotBrain;
use App\Http\Controllers\Controller;
use App\Shop\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Fiche lue au niveau débutant ou expert (SHP-04) : un moteur de règles, sans IA générative
 * (SPEC.md § 9.8). Le texte pré-écrit du niveau passe par `MascotBrain::explainFor()` (jargon
 * expliqué pour un débutant) et les avis sont triés par `rankReviews()`.
 */
class ShopAiController extends Controller
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly MascotBrain $brain,
    ) {}

    public function __invoke(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = $this->catalog->find($slug);

        abort_if($product === null, 404);

        $level = $request->validate([
            'level' => ['sometimes', Rule::in(MascotBrain::LEVELS)],
        ])['level'] ?? 'beginner';

        if (! $request->wantsJson()) {
            return back();
        }

        return response()->json([
            'level' => $level,
            'text' => $this->brain->explainFor($level, $product['texts'][$level]),
            'reviews' => $this->brain->rankReviews($product['reviews'], $level),
        ]);
    }
}
