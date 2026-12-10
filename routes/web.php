<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\PublicApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicApplicationController::class, 'create']);
Route::post('/applicants', [PublicApplicationController::class, 'store']);
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
Route::middleware('auth')->group(function () {
    Route::get('/admin/dashboard', fn () => Inertia\Inertia::render('Admin/Dashboard', ['summary' => [], 'ranked' => [], 'topFive' => []]));
});

