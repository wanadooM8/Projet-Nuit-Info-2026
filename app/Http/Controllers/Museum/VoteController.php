<?php

namespace App\Http\Controllers\Museum;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Vote ♥ pour l'objet d'une année (stub FND-02, rempli par MUS-09).
 */
class VoteController extends Controller
{
    public function __invoke(int $year): RedirectResponse
    {
        return back();
    }
}
