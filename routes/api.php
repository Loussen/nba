<?php

use App\Http\Controllers\Api\MainController;
use Illuminate\Support\Facades\Route;

Route::post('login', [MainController::class, 'login'])->name('login');
Route::post('register', [MainController::class, 'register'])->name('register');

Route::middleware('auth:sanctum')->name('nba.')->controller(MainController::class)->group(function(){
    Route::post('order-create', 'orderStore')->name('orderStore');

    Route::post('/orders/{order}/status', 'changeStatus');
});
