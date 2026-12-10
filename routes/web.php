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
    Route::get('/admin/dashboard', \App\Http\Controllers\Admin\DashboardController::class);
    Route::get('/admin/smart-analysis', \App\Http\Controllers\Admin\SmartAnalysisController::class);
    Route::get('/admin/applicants', [\App\Http\Controllers\Admin\ApplicantController::class, 'index']);
    Route::post('/admin/applicants', [\App\Http\Controllers\Admin\ApplicantController::class, 'store']);
    Route::put('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'update']);
    Route::get('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'show']);
    Route::delete('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'destroy']);
    Route::get('/admin/reports/print', [\App\Http\Controllers\Admin\ReportController::class, 'print']);
    Route::get('/admin/reports/export', [\App\Http\Controllers\Admin\ReportController::class, 'export']);
});

