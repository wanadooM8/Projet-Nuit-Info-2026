<?php

use App\Http\Controllers\HelpController;
use App\Http\Controllers\MascotController;
use Illuminate\Support\Facades\Route;

/*
 * Routes du musée : SPEC.md § 9.3. Chaque piste remplit son contrôleur
 * sans toucher à ce fichier ; les écrans curl se branchent par nom de route.
 */

require __DIR__.'/museum.php';
require __DIR__.'/shop.php';

Route::get('/aide', HelpController::class)->name('help');
Route::get('/mascotte', MascotController::class)->name('mascot');
