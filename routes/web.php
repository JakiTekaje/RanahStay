
<?php

use App\Http\Controllers\AiAgentController;
use App\Http\Controllers\AiRiskController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BookingChangeRequestController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\PublicBookingActionController;
use App\Http\Controllers\PublicInvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

Route::get('/ai-risk-center', [AiRiskController::class, 'publicCenter'])->name('ai-risk-center');

Route::get('/risk-map', [AiRiskController::class, 'riskMap'])->name('risk-map');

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

Route::get('/invoice/{booking}', [PublicInvoiceController::class, 'show'])
    ->middleware(['signed:relative', 'throttle:20,1'])
    ->name('public.invoices.show');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ai-risk', [AiRiskController::class, 'index'])->name('ai-risk.index');
    Route::post('/ai-agent/commands', [AiAgentController::class, 'store'])->name('ai-agent.commands.store');
    Route::post('/ai-agent/runs/{run}/approve', [AiAgentController::class, 'approve'])->name('ai-agent.runs.approve');
    Route::post('/ai-agent/runs/{run}/reject', [AiAgentController::class, 'reject'])->name('ai-agent.runs.reject');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account.update');
    Route::put('/settings/property', [SettingsController::class, 'updateProperty'])->name('settings.property.update');
    Route::post('/settings/disaster-mode/confirm', [SettingsController::class, 'confirmDisasterMode'])->name('settings.disaster-mode.confirm');
    Route::post('/settings/disaster-mode/deactivate', [SettingsController::class, 'deactivateDisasterMode'])->name('settings.disaster-mode.deactivate');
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
