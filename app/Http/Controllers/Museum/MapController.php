<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use Inertia\Response;

/**
 * Le plan accessible du musée (stub FND-02, rempli par MUS-10).
 */
class MapController extends Controller
{
    public function __invoke(): Response
    {
        return inertia('museum/map');
    }
}
