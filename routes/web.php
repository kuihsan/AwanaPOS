<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\TableController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'order-desk');
Route::get('/menu', [OrderController::class, 'menu']);
Route::get('/orders', [OrderController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/table-qr', [TableController::class, 'qrCodes'])->name('table.qr');
Route::get('/table/{table}', [TableController::class, 'show'])->whereNumber('table')->name('table.show');
Route::post('/table/{table}/register', [TableController::class, 'register'])->whereNumber('table')->middleware('throttle:30,1')->name('table.register');
Route::post('/table/{table}/orders', [TableController::class, 'order'])->whereNumber('table')->middleware('throttle:30,1')->name('table.order');
