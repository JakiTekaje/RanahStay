<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\PropertySetting;
use App\Models\Room;
use App\Services\BmkgWeatherAlertMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingChangeRequestController extends Controller
{
    public function index(): View
    {
        $changeRequests = BookingChangeRequest::query()
            ->with(['booking.guest:id,name', 'booking.room:id,name'])
            ->latest()
            ->paginate(20);

        return view('booking-change-requests.index', compact('changeRequests'));
    }

    public function approve(
        BookingChangeRequest $bookingChangeRequest,
        BmkgWeatherAlertMonitor $monitor,
    ): RedirectResponse {
        $bmkgStatus = null;
        $propertySettings = null;

        if ($bookingChangeRequest->action_type === 'reschedule') {
            $bmkgStatus = $monitor->refresh();
            $propertySettings = PropertySetting::query()->firstOrCreate(
                ['identifier' => 'property'],
                [
                    'property_name' => config('app.name'),
                    'property_province' => 'Sumatera Barat',
                ],
            );
        }

        DB::transaction(function () use ($bookingChangeRequest, $bmkgStatus, $propertySettings): void {
            $changeRequest = BookingChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($bookingChangeRequest->getKey());

            if ($changeRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'Permintaan ini sudah pernah diproses.',
                ]);
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($changeRequest->booking_id);

            if ($booking->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'request' => 'Booking tidak lagi berstatus confirmed sehingga permintaan tidak dapat disetujui.',
                ]);
            }

            if ($changeRequest->action_type === 'cancel') {
                $booking->update([
                    'status' => 'cancelled',
                    'checked_in_at' => null,
                ]);
            } else {
                $shiftDays = (int) CarbonImmutable::parse($booking->check_in)
                    ->diffInDays(CarbonImmutable::parse($changeRequest->new_check_in), false);

                if (abs($shiftDays) > (int) $propertySettings->max_reschedule_shift_days
                    && ! $bmkgStatus['extended_reschedule_active']) {
                    throw ValidationException::withMessages([
                        'request' => 'Perpanjangan reschedule akibat bencana sudah berakhir. Tanggal baru melewati batas kebijakan normal.',
                    ]);
                }

                Room::query()->lockForUpdate()->findOrFail($booking->room_id);
                $hasConflict = Booking::query()
                    ->where('room_id', $booking->room_id)
                    ->whereIn('status', ['confirmed', 'checked_in'])
                    ->whereDate('check_in', '<', $changeRequest->new_check_out)
                    ->whereDate('check_out', '>', $changeRequest->new_check_in)
                    ->whereKeyNot($booking->getKey())
                    ->exists();

                if ($hasConflict) {
                    throw ValidationException::withMessages([
                        'request' => 'Tanggal yang diminta sudah tidak tersedia. Tolak permintaan ini dan minta tamu mengajukan tanggal lain.',
                    ]);
                }

                $booking->update([
                    'check_in' => $changeRequest->new_check_in,
                    'check_out' => $changeRequest->new_check_out,
                    'total' => $changeRequest->proposed_total,
                ]);
            }

            $changeRequest->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'Permintaan berhasil disetujui.');
    }

    public function reject(BookingChangeRequest $bookingChangeRequest): RedirectResponse
    {
        if ($bookingChangeRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'request' => 'Permintaan ini sudah pernah diproses.',
            ]);
        }

        $bookingChangeRequest->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Permintaan ditolak.');
    }

    public function markRefundProcessed(BookingChangeRequest $bookingChangeRequest): RedirectResponse
    {
        if ($bookingChangeRequest->action_type !== 'cancel'
            || $bookingChangeRequest->status !== 'approved'
            || $bookingChangeRequest->refund_status !== 'pending_manual') {
            throw ValidationException::withMessages([
                'request' => 'Hanya refund pembatalan yang sudah disetujui dan masih pending manual dapat ditandai selesai.',
            ]);
        }

        $bookingChangeRequest->update([
            'refund_status' => 'processed_manual',
            'refund_processed_at' => now(),
        ]);

        return back()->with('success', 'Refund ditandai sudah diproses secara manual.');
    }
}
