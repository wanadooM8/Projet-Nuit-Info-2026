<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use Inertia\Response;

/**
 * Le couloir du musée (stub FND-02, rempli par MUS-01).
 */
class CorridorController extends Controller
{
    public const ARRIVAL_YEAR = 2026;

    public function home(): Response
    {
        return $this->show(self::ARRIVAL_YEAR);
    }

    public function show(int $year): Response
    {
        return inertia('museum/corridor', [
            'currentYear' => $year,
        ]);
    }
}
