<?php

use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VoucherController::class, 'index'])->name('home');
Route::post('/orders', [VoucherController::class, 'store'])->name('orders.store');
