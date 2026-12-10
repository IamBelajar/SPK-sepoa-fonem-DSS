<?php

use App\Http\Controllers\PublicApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicApplicationController::class, 'create']);
Route::post('/applicants', [PublicApplicationController::class, 'store']);

