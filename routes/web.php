<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MapController; // Memanggil MapController

// Mengarahkan halaman utama (/) ke fungsi index di MapController
Route::get('/', [MapController::class, 'index']);