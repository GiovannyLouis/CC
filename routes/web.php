<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FaceBlurController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [FaceBlurController::class, 'index'])->name('face-blur.index');
    Route::post('/detect-faces', [FaceBlurController::class, 'detect'])->name('face-blur.detect');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/face', [ProfileController::class, 'uploadFace'])->name('profile.face.upload');
    Route::delete('/profile/face', [ProfileController::class, 'deleteFace'])->name('profile.face.delete');
    Route::get('/profile/face-image', [ProfileController::class, 'faceImage'])->name('profile.face.image');
});