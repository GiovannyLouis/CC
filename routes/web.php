<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Middleware\EnsureSupabaseAuthenticated;

Route::get('/register', [RegisterController::class, 'showForm'])->name('register.form');
Route::post('/register', [RegisterController::class, 'submitForm'])->name('register.submit');

Route::get('/login', [LoginController::class, 'showForm'])->name('login.form');
Route::post('/login', [LoginController::class, 'submitForm'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware([EnsureSupabaseAuthenticated::class])->group(function () {
    Route::get('/', [GameController::class, 'index'])->name('game.index');
    Route::post('/click', [GameController::class, 'click'])->name('game.click');
});