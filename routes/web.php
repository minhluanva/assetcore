<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SocialiteController;
use App\Http\Controllers\ExportController;
use App\Livewire\RestockReviewPage;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    if (Auth::check() && (Auth::user()->hasRole('super_admin') || Auth::user()->hasRole('admin'))) {
        return redirect('/admin');
    }

    return redirect('/user');
});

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

Route::get('/export/wifi-ap-template', [ExportController::class, 'exportWifiApTemplate'])
    ->middleware(['auth'])
    ->name('export.wifi-ap-template');

Route::get('/export/camera-template', [ExportController::class, 'exportCameraTemplate'])
    ->middleware(['auth'])
    ->name('export.camera-template');

Route::get('/export/printer-template', [ExportController::class, 'exportPrinterTemplate'])
    ->middleware(['auth'])
    ->name('export.printer-template');

Route::get('/export/projector-template', [ExportController::class, 'exportProjectorTemplate'])
    ->middleware(['auth'])
    ->name('export.projector-template');

Route::get('/handovers/{handover}/preview', [ExportController::class, 'previewHandoverPdf'])
    ->middleware(['auth'])
    ->name('handovers.preview');

Route::get('/handovers/{handover}/pdf', [ExportController::class, 'downloadHandoverPdf'])
    ->middleware(['auth'])
    ->name('handovers.pdf');

Route::get('/assets-qr/print-labels', [\App\Http\Controllers\AssetQrLabelController::class, 'print'])
    ->middleware(['auth'])
    ->name('assets.print-qr-labels');

Route::get('/q/{asset}', function (int $asset) {
    return redirect()->route('filament.admin.resources.assets.view', ['record' => $asset]);
})->name('assets.qr-redirect');

Route::get('/admin/bitlocker/template-csv', function () {
    return response(\App\Services\BitlockerImportService::getCsvTemplateContent(), 200, [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="bitlocker_import_template.csv"',
    ]);
})->middleware(['auth'])->name('bitlocker.template-csv');

Route::get('/admin/bitlocker/collector-ps1', function () {
    return response(\App\Services\BitlockerImportService::getPowerShellCollectorScript(), 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="Collect-BitLocker.ps1"',
    ]);
})->middleware(['auth'])->name('bitlocker.collector-ps1');


// Admin panel Socialite auth routes
Route::get('/admin/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->name('admin.socialite.redirect')
    ->defaults('panel', 'admin');

Route::get('/admin/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->name('admin.socialite.callback');

// Employee panel Socialite auth routes
Route::get('/user/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->name('app.socialite.redirect')
    ->defaults('panel', 'app');

Route::get('/user/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->name('app.socialite.callback');
Route::get('/ping-test', function () {
    return response('pong at ' . microtime(true));
});
require __DIR__ . '/auth.php';

