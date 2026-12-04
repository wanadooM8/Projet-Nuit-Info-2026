<?php

use App\Http\Controllers\HelpController;
use App\Http\Controllers\MascotController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Routes du musée : SPEC.md § 9.3. Chaque piste remplit son contrôleur
 * sans toucher à ce fichier ; les écrans curl se branchent par nom de route.
 */

require __DIR__.'/museum.php';
require __DIR__.'/shop.php';
require __DIR__.'/live.php';

Route::get('/aide', HelpController::class)->name('help');
Route::get('/mascotte', MascotController::class)->name('mascot');

/*
 * Raccourci /{année} (TRM-16) : « curl -sL …/2012 » mène à la salle, comme Kairo le promet.
 * La requête brute est gardée (?nocolor, ?couleurs=16… : ConvertEmptyStringsToNull viderait
 * ?nocolor) ; curl -L suit la redirection.
 */
Route::get('/{year}', function (Request $request, string $year): RedirectResponse {
    $query = $request->getQueryString();

    return redirect()->to(route('museum.year', ['year' => $year]).($query === null ? '' : '?'.$query));
})->where('year', '20(0[6-9]|[1-3][0-9]|4[0-6])')->name('museum.year.short');
