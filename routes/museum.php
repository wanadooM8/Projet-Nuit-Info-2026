<?php

use App\Http\Controllers\Museum\CorridorController;
use App\Http\Controllers\Museum\MapController;
use App\Http\Controllers\Museum\TravelController;
use App\Http\Controllers\Museum\VoteController;
use Illuminate\Support\Facades\Route;

/** Années exposées : 2006 → 2046. */
$exhibitedYear = '20(0[6-9]|[1-3][0-9]|4[0-6])';

Route::get('/', [CorridorController::class, 'home'])->name('home');
Route::get('/plan', MapController::class)->name('museum.map');

Route::get('/annee/{year}', [CorridorController::class, 'show'])
    ->where('year', $exhibitedYear)
    ->name('museum.year');

Route::post('/annee/{year}/vote', VoteController::class)
    ->where('year', $exhibitedYear)
    ->name('museum.vote');

Route::get('/voyage/{year}', TravelController::class)
    ->where('year', $exhibitedYear)
    ->name('travel');
