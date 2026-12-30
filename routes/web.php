
<?php

use App\Http\Controllers\AiRiskController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BookingChangeRequestController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\PublicBookingActionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'page' => 'ai-risk-center',
    ]);
})->name('home');

Route::get('/risk-map', function () {
    return view('welcome', [
        'page' => 'risk-map',
    ]);
})->name('risk-map');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['signed:relative', 'throttle:10,1'])->group(function () {
    Route::get('/booking-actions/{booking}', [PublicBookingActionController::class, 'show'])
        ->name('public.booking-actions.show');
    Route::post('/booking-actions/{booking}', [PublicBookingActionController::class, 'store'])
        ->name('public.booking-actions.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ai-risk', [AiRiskController::class, 'index'])->name('ai-risk.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account.update');
    Route::put('/settings/property', [SettingsController::class, 'updateProperty'])->name('settings.property.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');

    Route::post('/bookings/{booking}/public-action-link', [BookingController::class, 'issuePublicActionLink'])
        ->name('bookings.public-action-link');
    Route::resource('bookings', BookingController::class);
    Route::resource('rooms', RoomController::class);
    Route::resource('guests', GuestController::class);

    Route::get('/booking-change-requests', [BookingChangeRequestController::class, 'index'])
        ->name('booking-change-requests.index');
    Route::post('/booking-change-requests/{bookingChangeRequest}/approve', [BookingChangeRequestController::class, 'approve'])
        ->name('booking-change-requests.approve');
    Route::post('/booking-change-requests/{bookingChangeRequest}/reject', [BookingChangeRequestController::class, 'reject'])
        ->name('booking-change-requests.reject');
    Route::post('/booking-change-requests/{bookingChangeRequest}/refund-processed', [BookingChangeRequestController::class, 'markRefundProcessed'])
        ->name('booking-change-requests.refund-processed');
});
