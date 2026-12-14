<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| /admin          -> Panel admin (Filament) untuk Super Admin, Owner, Staff
| /toko/{slug}    -> Katalog publik toko + order via WhatsApp
*/

Route::redirect('/', '/admin');

Route::get('/toko/{slug}', [CatalogController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('catalog.show');

// Rate limit: maks 10 pesanan / menit per IP (anti-spam & brute force).
Route::post('/toko/{slug}/order', [CatalogController::class, 'order'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->middleware('throttle:10,1')
    ->name('catalog.order');
