<?php

use App\Http\Controllers\Shop\ShopAiController;
use App\Http\Controllers\Shop\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/boutique', [ShopController::class, 'index'])->name('shop.index');

Route::get('/boutique/{slug}', [ShopController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('shop.show');

Route::post('/boutique/{slug}/expliquer', ShopAiController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('shop.explain');
