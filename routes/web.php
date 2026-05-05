<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidPaymentController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/layar-kasir', [RfidPaymentController::class, 'showScreen'])->name('layar-kasir');
