<?php

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\ApplicationFileController as AdminApplicationFileController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CandidateImportController;
use App\Http\Controllers\Admin\ScoreRuleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Candidate\ApplicationController as CandidateApplicationController;
use App\Http\Controllers\Candidate\VerificationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AdminAuthController::class, 'login']);
Route::post('/verify-candidate', [VerificationController::class, 'store'])->middleware('throttle:verify-candidate');
Route::post('/logout', [AdminAuthController::class, 'logout'])->middleware(['auth:sanctum', 'admin']);

Route::middleware('candidate.verified')->group(function () {
    Route::post('/applications', [CandidateApplicationController::class, 'store']);
    Route::get('/applications/{passport}', [CandidateApplicationController::class, 'show']);
    Route::post('/applications/{application}/files', [CandidateApplicationController::class, 'upload']);
});

Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/import-candidates', [CandidateImportController::class, 'store']);
    Route::get('/applications', [AdminApplicationController::class, 'index']);
    Route::get('/applications/{id}', [AdminApplicationController::class, 'show'])->whereNumber('id');
    Route::post('/applications/{application}/score', [AdminApplicationController::class, 'score']);
    Route::post('/applications/{application}/status', [AdminApplicationController::class, 'updateStatus']);
    Route::get('/export', [AdminApplicationController::class, 'export']);
    Route::get('/files/{file}', [AdminApplicationFileController::class, 'download']);
    Route::get('/score-rules', [ScoreRuleController::class, 'index']);
});
