<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SocialiteController;
use App\Http\Controllers\ExportController;
use App\Livewire\RestockReviewPage;

Route::redirect('/', '/admin');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Export routes
Route::get('/restock-review/{token}', RestockReviewPage::class)
    ->name('restock-review.show');

Route::get('/export/assignment-report', [ExportController::class, 'exportAssignmentReport'])
    ->middleware(['auth', 'verified'])
    ->name('export.assignment-report');

Route::get('/export/asset-report', [ExportController::class, 'exportAssetReport'])
    ->middleware(['auth', 'verified'])
    ->name('export.asset-report');

Route::get('/export/employee-report', [ExportController::class, 'exportEmployeeReport'])
    ->middleware(['auth', 'verified'])
    ->name('export.employee-report');

Route::get('/handovers/{handover}/preview', [ExportController::class, 'previewHandoverPdf'])
    ->middleware(['auth'])
    ->name('handovers.preview');

Route::get('/handovers/{handover}/pdf', [ExportController::class, 'downloadHandoverPdf'])
    ->middleware(['auth'])
    ->name('handovers.pdf');


// Admin panel Socialite auth routes
Route::get('/admin/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->name('admin.socialite.redirect')
    ->defaults('panel', 'admin');

Route::get('/admin/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->name('admin.socialite.callback');

// Employee panel Socialite auth routes
Route::get('/app/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->name('app.socialite.redirect')
    ->defaults('panel', 'app');

Route::get('/app/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->name('app.socialite.callback');
Route::get('/ping-test', function () {
    return response('pong at ' . microtime(true));
});
require __DIR__ . '/auth.php';

