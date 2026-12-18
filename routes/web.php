<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\PublicApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicApplicationController::class, 'create']);
Route::get('/daftar', [PublicApplicationController::class, 'form']);
Route::post('/applicants', [PublicApplicationController::class, 'store'])->middleware('throttle:10,1');
// Limited so the form cannot be used to guess many emails quickly.
Route::get('/applicants/lookup', [PublicApplicationController::class, 'lookup'])->middleware('throttle:20,1');
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
Route::middleware('auth')->group(function () {
    Route::get('/admin/dashboard', \App\Http\Controllers\Admin\DashboardController::class);
    Route::get('/admin/smart-analysis', \App\Http\Controllers\Admin\SmartAnalysisController::class);
    Route::post('/admin/periods', [\App\Http\Controllers\Admin\PeriodController::class, 'store']);
    Route::put('/admin/periods/{period}/rules', [\App\Http\Controllers\Admin\PeriodController::class, 'updateRules']);
    Route::post('/admin/periods/{period}/activate', [\App\Http\Controllers\Admin\PeriodController::class, 'activate']);
    Route::get('/admin/applicants', [\App\Http\Controllers\Admin\ApplicantController::class, 'index']);
    Route::post('/admin/applicants', [\App\Http\Controllers\Admin\ApplicantController::class, 'store']);
    Route::put('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'update']);
    Route::get('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'show']);
    Route::delete('/admin/applicants/{applicant}', [\App\Http\Controllers\Admin\ApplicantController::class, 'destroy']);
    Route::put('/admin/applications/{application}', [\App\Http\Controllers\Admin\ApplicationController::class, 'update']);
    Route::delete('/admin/applications/{application}', [\App\Http\Controllers\Admin\ApplicationController::class, 'destroy']);
    Route::get('/admin/reports/print', [\App\Http\Controllers\Admin\ReportController::class, 'print']);
    Route::get('/admin/reports/export', [\App\Http\Controllers\Admin\ReportController::class, 'export']);
});

