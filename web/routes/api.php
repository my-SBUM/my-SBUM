<?php

use App\Http\Controllers\MobileAlatController;
use App\Http\Controllers\MobileAuthController;
use App\Http\Controllers\MobileRuanganController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Katalog Ruangan
Route::get('rooms', [MobileRuanganController::class, 'index']);
Route::get('rooms/{room}/image', [MobileRuanganController::class, 'image'])->whereNumber('room');

// Katalog Peralatan (Alat)
Route::get('alats', [MobileAlatController::class, 'index']);
Route::get('alats/{alat}/image', [MobileAlatController::class, 'image'])->whereNumber('alat');

// Akses File Storage Publik (digunakan oleh foto ruangan & alat)
Route::get('storage/{path}', function (string $path) {
    if (str_contains($path, '..') || !Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->where('path', '.*');

// Autentikasi Mobile
Route::post('login', [MobileAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [MobileAuthController::class, 'register'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [MobileAuthController::class, 'me']);
    Route::patch('profile', [MobileAuthController::class, 'updateProfile']);
    Route::post('profile/picture', [MobileAuthController::class, 'updateProfilePicture']);
    Route::post('profile/password', [MobileAuthController::class, 'updatePassword']);
    Route::post('logout', [MobileAuthController::class, 'logout']);
});