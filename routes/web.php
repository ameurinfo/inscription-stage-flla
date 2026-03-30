<?php

use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminFileDownloadController;
use App\Http\Controllers\Web\CandidateAuthController;
use App\Livewire\Admin\Applications\IndexPage as ApplicationsIndexPage;
use App\Livewire\Admin\Applications\ShowPage as ApplicationShowPage;
use App\Livewire\Admin\DashboardPage;
use App\Livewire\Admin\ImportPage;
use App\Livewire\Admin\ScoreRulesPage;
use App\Livewire\Admin\SettingsPage;
use App\Livewire\Candidate\PortalPage as CandidatePortalPage;
use App\Livewire\Candidate\VerifyPage as CandidateVerifyPage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/candidate', CandidateVerifyPage::class)->name('candidate.verify');
Route::middleware(['candidate.web'])->prefix('candidate')->name('candidate.')->group(function () {
    Route::get('/portal', CandidatePortalPage::class)->name('portal');
    Route::post('/logout', [CandidateAuthController::class, 'destroy'])->name('logout');
});

Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'store'])->name('admin.login.store');

Route::middleware(['admin.web'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardPage::class)->name('dashboard');
    Route::get('/applications', ApplicationsIndexPage::class)->name('applications.index');
    Route::get('/applications/{application}', ApplicationShowPage::class)->name('applications.show');
    Route::get('/import', ImportPage::class)->name('import');
    Route::get('/score-rules', ScoreRulesPage::class)->name('score-rules.index');
    Route::get('/settings', SettingsPage::class)->name('settings.index');
    Route::get('/files/{file}', AdminFileDownloadController::class)->name('files.download');
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
});