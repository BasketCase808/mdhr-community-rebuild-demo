<?php

use App\Http\Controllers\ListenerPingController;
use App\Http\Controllers\NowPlayingController;
use App\Http\Controllers\RecordingController;
use App\Http\Controllers\StreamProxyController;
use App\Models\LegacyRedirect;
use Illuminate\Support\Facades\Route;

// ---- Public pages (Livewire 4 single-file components) ----
Route::livewire('/', 'pages.home')->name('home');
Route::livewire('/schedules', 'pages.schedules')->name('schedules');
Route::livewire('/djs', 'pages.djs')->name('djs');
Route::livewire('/djs/{dj}', 'pages.dj-profile')->name('djs.show');
Route::livewire('/recorded-shows', 'pages.recorded-shows')->name('recorded-shows');
Route::livewire('/chat', 'pages.chat')->name('chat');
Route::livewire('/social', 'pages.social')->name('social');

// ---- Player / stream endpoints ----
Route::get('/api/now-playing', NowPlayingController::class)->name('api.now-playing');
Route::post('/api/chat/ping', ListenerPingController::class)->name('api.chat.ping');
Route::get('/stream/proxy', StreamProxyController::class)->name('stream.proxy');

// DJ source auth bridge for Liquidsoap harbor (called by radio/dj-auth.sh)
Route::post('/api/dj-auth', \App\Http\Controllers\StreamAuthController::class)->name('api.dj-auth');

Route::get('/recordings/{recordedShow}/stream', [RecordingController::class, 'stream'])->name('recordings.stream');
Route::get('/recordings/{recordedShow}/download', [RecordingController::class, 'download'])->name('recordings.download');

// ---- Push notifications (web push / VAPID) ----
Route::middleware('auth')->prefix('push')->name('push.')->group(function () {
    Route::get('/vapid-key', [\App\Http\Controllers\PushSubscriptionController::class, 'vapidKey'])->name('vapid-key');
    Route::post('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('subscribe');
    Route::delete('/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])->name('unsubscribe');
});

// ---- DJ portal ----
Route::livewire('/dj', 'dj.portal')
    ->middleware(['auth', 'role:djuser,dj,admin,moderator'])
    ->name('dj.portal');

// ---- Admin ----
Route::middleware(['auth', 'role:admin,moderator'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', 'admin.dashboard')->name('dashboard');
    Route::livewire('/stream', 'admin.stream-hub')->name('stream');
    Route::livewire('/schedules', 'admin.schedules')->name('schedules');
    Route::livewire('/djs', 'admin.djs')->name('djs');
    Route::livewire('/users', 'admin.users')->name('users');
    Route::livewire('/recorded-shows', 'admin.recorded-shows')->name('recorded-shows');
    Route::livewire('/chat', 'admin.chat')->name('chat');
    Route::livewire('/settings', 'admin.settings')->name('settings');
    Route::livewire('/design', 'admin.design')->name('design');
});

// ---- Account ----
Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// ---- Breeze auth ----
require __DIR__.'/auth.php';

// ---- Legacy fallback: unmatched GET paths consult legacy_redirects ----
Route::fallback(function () {
    $path = '/'.ltrim(request()->path(), '/');
    $candidates = array_unique([
        $path,
        preg_replace('/\.(php|html?)$/i', '', $path) ?: $path,
        rtrim($path, '/'),
    ]);

    $redirect = LegacyRedirect::whereIn('old_path', $candidates)->first();
    if ($redirect) {
        return redirect($redirect->new_path, $redirect->status_code ?: 301);
    }

    abort(404);
});
