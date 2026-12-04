<?php

use App\Http\Controllers\Live\ByeController;
use App\Http\Controllers\Live\CommandController;
use App\Http\Controllers\Live\HelpController;
use App\Http\Controllers\Live\MapController;
use App\Http\Controllers\Live\ScriptController;
use App\Http\Controllers\Live\VoteController;
use App\Http\Controllers\Live\YearController;
use Illuminate\Support\Facades\Route;

/*
 * Visite interactive « curl -sL …/go | sh » (SPEC.md § 9.3 et § 9.4, protocole live).
 * Le middleware ServeTerminalClients laisse passer /go et /live/* tels quels.
 */

Route::get('/go', ScriptController::class)->name('live.script');

Route::prefix('live')->name('live.')->group(function (): void {
    Route::get('/', HelpController::class)->name('home');
    Route::get('/aide', HelpController::class)->name('help');
    Route::get('/au-revoir', ByeController::class)->name('bye');
    Route::get('/plan/{year?}', MapController::class)
        ->where('year', '20(0[6-9]|[1-3][0-9]|4[0-6])')
        ->name('map');
    Route::get('/annee/{year}/{onglet?}', YearController::class)
        ->where(['year' => '20(0[6-9]|[1-3][0-9]|4[0-6])', 'onglet' => 'objet|histoire|kairo|savoir'])
        ->name('year');
    Route::post('/annee/{year}/vote', VoteController::class)
        ->where('year', '20(0[6-9]|[1-3][0-9]|4[0-6])')
        ->name('vote');
    Route::post('/commande', CommandController::class)->middleware('throttle:60,1')->name('command');
});
