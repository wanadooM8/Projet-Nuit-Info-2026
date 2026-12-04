<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Réécriture débutant/expert d'une fiche produit (stub FND-02, rempli par SHP-04).
 */
class ShopAiController extends Controller
{
    public function __invoke(string $slug): RedirectResponse
    {
        return back();
    }
}
