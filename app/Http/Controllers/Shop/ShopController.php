<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Inertia\Response;

/**
 * La boutique du musée (stub FND-02, rempli par SHP-01).
 */
class ShopController extends Controller
{
    public function index(): Response
    {
        return inertia('shop/index');
    }

    public function show(string $slug): Response
    {
        return inertia('shop/show', [
            'slug' => $slug,
        ]);
    }
}
