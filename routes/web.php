<?php

use App\Http\Controllers\Admin\AlbumController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ChapelAreaController;
use App\Http\Controllers\Admin\ChapelController;
use App\Http\Controllers\Admin\ClergyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SuccessionController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PublicAlbumController;
use App\Http\Controllers\Public\PublicChapelController;
use App\Http\Controllers\Public\PublicClergyController;
use Illuminate\Support\Facades\Route;

// Public website: walang auth, GET lang.
Route::get('/', [HomeController::class, 'index'])->name('public.home');
Route::get('/albums', [PublicAlbumController::class, 'index'])->name('public.albums.index');
Route::get('/albums/{album:slug}', [PublicAlbumController::class, 'show'])
    ->where('album', '[a-z0-9-]+')
    ->name('public.albums.show');
Route::get('/clergies', [PublicClergyController::class, 'index'])->name('public.clergies.index');
Route::get('/chapels', [PublicChapelController::class, 'index'])->name('public.chapels.index');

Route::middleware(['auth', 'ensure.admin.active', 'inactivity.timeout'])->group(function () {
    Route::redirect('/admin', '/admin/dashboard');

    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->whereUuid('id')
        ->name('admin.notifications.read');

    // Clergies: index, store, update lang. Walang DELETE route.
    Route::get('/admin/clergies', [ClergyController::class, 'index'])->name('admin.clergies.index');
    Route::post('/admin/clergies', [ClergyController::class, 'store'])->name('admin.clergies.store');
    Route::put('/admin/clergies/{clergy}', [ClergyController::class, 'update'])
        ->whereNumber('clergy')
        ->name('admin.clergies.update');

    // Albums at galleries.
    Route::get('/admin/albums', [AlbumController::class, 'index'])->name('admin.albums.index');
    Route::post('/admin/albums', [AlbumController::class, 'store'])->name('admin.albums.store');
    Route::post('/admin/albums/upload', [GalleryController::class, 'upload'])->name('admin.albums.upload');
    Route::put('/admin/albums/{album}', [AlbumController::class, 'update'])
        ->whereNumber('album')
        ->name('admin.albums.update');
    Route::delete('/admin/albums/{album}', [AlbumController::class, 'destroy'])
        ->whereNumber('album')
        ->name('admin.albums.destroy');
    Route::get('/admin/albums/{album:slug}', [GalleryController::class, 'show'])
        ->where('album', '[a-z0-9-]+')
        ->name('admin.albums.show');
    Route::post('/admin/galleries/move', [GalleryController::class, 'move'])->name('admin.galleries.move');
    Route::delete('/admin/galleries', [GalleryController::class, 'destroy'])->name('admin.galleries.destroy');

    // Chapels at areas: iisang page. Walang DELETE route.
    Route::get('/admin/chapels', [ChapelController::class, 'index'])->name('admin.chapels.index');

    Route::post('/admin/chapel-areas', [ChapelAreaController::class, 'store'])->name('admin.chapel_areas.store');
    Route::put('/admin/chapel-areas/{area}', [ChapelAreaController::class, 'update'])
        ->whereNumber('area')
        ->name('admin.chapel_areas.update');
    Route::patch('/admin/chapel-areas/{area}/disable', [ChapelAreaController::class, 'disable'])
        ->whereNumber('area')
        ->name('admin.chapel_areas.disable');
    Route::patch('/admin/chapel-areas/{area}/enable', [ChapelAreaController::class, 'enable'])
        ->whereNumber('area')
        ->name('admin.chapel_areas.enable');

    Route::post('/admin/chapels', [ChapelController::class, 'store'])->name('admin.chapels.store');
    Route::put('/admin/chapels/{chapel}', [ChapelController::class, 'update'])
        ->whereNumber('chapel')
        ->name('admin.chapels.update');
    Route::patch('/admin/chapels/{chapel}/disable', [ChapelController::class, 'disable'])
        ->whereNumber('chapel')
        ->name('admin.chapels.disable');
    Route::patch('/admin/chapels/{chapel}/enable', [ChapelController::class, 'enable'])
        ->whereNumber('chapel')
        ->name('admin.chapels.enable');

    // Audit logs: read-only. GET lang.
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit_logs.index');

    Route::get('/admin/settings', [SettingsController::class, 'show'])->name('admin.settings');
    Route::post('/admin/settings/change-email', [SettingsController::class, 'changeEmail'])
        ->name('admin.settings.change_email');

    Route::post('/admin/settings/succession/confirm-password', [SuccessionController::class, 'confirmPassword'])
        ->name('admin.settings.succession.confirm_password');
    Route::post('/admin/settings/succession/stage', [SuccessionController::class, 'stage'])
        ->middleware('throttle:5,1')
        ->name('admin.settings.succession.stage');
    Route::post('/admin/settings/succession/agree', [SuccessionController::class, 'agree'])
        ->name('admin.settings.succession.agree');
    Route::post('/admin/settings/succession/cancel', [SuccessionController::class, 'cancel'])
        ->name('admin.settings.succession.cancel');

    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');
});