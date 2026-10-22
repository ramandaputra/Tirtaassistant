<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Knowledge Base Route (Protected with Authentication)
Route::get('/knowledge-base', function () {
    return view('knowledge-base');
})->name('knowledge-base')->middleware('auth');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/chatbot', function () {
    return view('welcome');
});

// Serve widget.js with CORS + caching headers for cross-origin embedding
Route::get('/widget.js', function () {
    $path = public_path('widget.js');

    return response()->file($path, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});
