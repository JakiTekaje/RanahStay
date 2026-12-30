<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitBookingActionRequest;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\PropertySetting;
use App\Services\BmkgWeatherAlertMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class PublicBookingActionController extends Controller
{
    public function show(Booking $booking, BmkgWeatherAlertMonitor $monitor): View
    {
        if (! $this->hasCurrentPublicActionToken($booking)) {
            abort(410);
        }

        if ($booking->public_action_used_at !== null) {
            return $this->waitingView($booking);
        }

        $booking->load(['guest:id,name', 'room:id,name']);
        $bmkgStatus = $monitor->refresh();
        $canRequestDisasterCancellation = $this->canRequestDisasterCancellation(
            $bmkgStatus['extended_reschedule_active'],
        );
        $propertySettings = $this->propertySettings();
        $hasPendingRequest = $booking->changeRequests()->where('status', 'pending')->exists();
        $latestChangeRequests = $booking->changeRequests()->latest()->limit(5)->get();
        $actionUrl = URL::temporarySignedRoute(
            'public.booking-actions.show',
            now()->addHours((int) $propertySettings->public_action_link_hours),
            [
                'booking' => $booking->getKey(),
                'token' => $booking->token,
            ],
            absolute: false,
        );

        return view('booking-actions.show', compact(
            'booking',
            'bmkgStatus',
            'canRequestDisasterCancellation',
            'propertySettings',
            'hasPendingRequest',
            'latestChangeRequests',
            'actionUrl',
        ));
    }

    public function store(
        SubmitBookingActionRequest $request,
        Booking $booking,
        BmkgWeatherAlertMonitor $monitor,
    ): View {
        $data = $request->validated();

        if (! $this->hasCurrentPublicActionToken($booking)) {
            abort(410);
        }

        if ($booking->public_action_used_at !== null) {
            return $this->waitingView($booking);
        }

        $booking->loadMissing(['guest:id,name,phone', 'room:id,name']);
        $propertySettings = $this->propertySettings();
        $bmkgStatus = $monitor->refresh();
        $canRequestDisasterCancellation = $this->canRequestDisasterCancellation(
            $bmkgStatus['extended_reschedule_active'],
        );

        if ($booking->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'action_type' => 'Tautan ini hanya dapat digunakan untuk booking yang masih berstatus confirmed.',
            ]);
        }

        if ($booking->changeRequests()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'action_type' => 'Sudah ada permintaan yang menunggu persetujuan untuk booking ini.',
            ]);
        }

        if ($data['action_type'] === 'cancel') {
            $refundPercent = $data['cancellation_reason'] === 'disaster'
                ? (int) $propertySettings->disaster_refund_percent
                : (int) $propertySettings->user_cancellation_refund_percent;

            if ($data['cancellation_reason'] === 'disaster' && ! $canRequestDisasterCancellation) {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'Klaim bencana hanya dapat diajukan saat status bencana aktif.',
                ]);
            }

            $changeRequest = DB::transaction(function () use ($booking, $data, $refundPercent): BookingChangeRequest {
                $this->consumePublicActionLink($booking);

                return $booking->changeRequests()->create([
                    'action_type' => 'cancel',
                    'cancellation_reason' => $data['cancellation_reason'],
                    'status' => 'pending',
                    'refund_percent' => $refundPercent,
                    'refund_amount' => round((float) $booking->total * $refundPercent / 100, 2),
                    'refund_status' => $refundPercent > 0 ? 'pending_manual' : null,
                ]);
            });

            return $this->whatsappHandoffView($booking, $changeRequest);
        }

        $newCheckIn = CarbonImmutable::parse($data['new_check_in']);
        $originalCheckIn = CarbonImmutable::parse($booking->check_in);
        $shiftDays = (int) $originalCheckIn->diffInDays($newCheckIn, false);
        $allowedShift = (int) $propertySettings->max_reschedule_shift_days;
        $extendedByDisaster = $bmkgStatus['extended_reschedule_active'];

        if (abs($shiftDays) > $allowedShift && ! $extendedByDisaster) {
            throw ValidationException::withMessages([
                'new_check_in' => sprintf('Tanggal check-in baru maksimal bergeser %d hari.', $allowedShift),
            ]);
        }

        if ($extendedByDisaster && ! $propertySettings->property_access_reopened
            && $newCheckIn->lessThanOrEqualTo($originalCheckIn)) {
            throw ValidationException::withMessages([
                'new_check_in' => 'Selama akses penginapan belum pulih, tanggal baru harus setelah tanggal check-in awal.',
            ]);
        }

        $newCheckOut = CarbonImmutable::parse($data['new_check_out']);
        $newTotal = $this->availableRoomTotal(
            $booking,
            $newCheckIn,
            $newCheckOut,
        );

        $changeRequest = DB::transaction(function () use (
            $booking,
            $newCheckIn,
            $newCheckOut,
            $newTotal,
        ): BookingChangeRequest {
            $this->consumePublicActionLink($booking);

            return $booking->changeRequests()->create([
                'action_type' => 'reschedule',
                'new_check_in' => $newCheckIn->toDateString(),
                'new_check_out' => $newCheckOut->toDateString(),
                'proposed_total' => $newTotal,
                'status' => 'pending',
                'refund_amount' => null,
                'refund_status' => null,
            ]);
        });

        return $this->whatsappHandoffView($booking, $changeRequest);
    }

    private function whatsappHandoffView(
        Booking $booking,
        BookingChangeRequest $changeRequest,
    ): View {
        $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'));

        if ($adminNumber === '') {
            Log::error('WhatsApp admin number is not configured for a customer booking request.', [
                'booking_id' => $booking->getKey(),
                'change_request_id' => $changeRequest->getKey(),
            ]);

            return view('booking-actions.whatsapp-redirect', [
                'booking' => $booking,
                'changeRequest' => $changeRequest,
                'whatsappUrl' => null,
            ]);
        }

        $messageLines = [
            'Permintaan booking RanahStay',
            'Kode booking: '.$booking->code,
            'Nama customer: '.$booking->guest->name,
            'Nomor customer: '.$booking->guest->phone,
            'Kamar: '.$booking->room->name,
            'Check-in saat ini: '.$booking->check_in,
            'Check-out saat ini: '.$booking->check_out,
        ];

        if ($changeRequest->action_type === 'cancel') {
            $messageLines[] = 'Pilihan: Pembatalan';
            $messageLines[] = 'Alasan: '.($changeRequest->cancellation_reason === 'disaster'
                ? 'Bencana alam'
                : 'Keinginan pribadi');
            $messageLines[] = sprintf(
                'Estimasi refund: %d%% (Rp%s), diproses manual setelah persetujuan admin.',
                $changeRequest->refund_percent,
                number_format((float) $changeRequest->refund_amount, 0, ',', '.'),
            );
        } else {
            $messageLines[] = 'Pilihan: Reschedule';
            $messageLines[] = 'Check-in yang diminta: '.$changeRequest->new_check_in->format('Y-m-d');
            $messageLines[] = 'Check-out yang diminta: '.$changeRequest->new_check_out->format('Y-m-d');
            $messageLines[] = 'Perkiraan total baru: Rp'.number_format((float) $changeRequest->proposed_total, 0, ',', '.');
        }

        $messageLines[] = 'Status: Menunggu keputusan admin.';
        $messageLines[] = 'Permintaan tersimpan di sistem. Mohon cek dan proses melalui halaman Permintaan Tamu.';
        $whatsappUrl = 'https://wa.me/'.$adminNumber.'?text='.rawurlencode(implode("\n", $messageLines));

        return view('booking-actions.whatsapp-redirect', compact(
            'booking',
            'changeRequest',
            'whatsappUrl',
        ));
    }

    private function propertySettings(): PropertySetting
    {
        return PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => config('app.name'),
                'property_province' => 'Sumatera Barat',
            ],
        );
    }

    private function canRequestDisasterCancellation(bool $extendedRescheduleActive): bool
    {
        return $extendedRescheduleActive || app()->isLocal();
    }

    private function consumePublicActionLink(Booking $booking): void
    {
        $updated = Booking::query()
            ->whereKey($booking->getKey())
            ->where('status', 'confirmed')
            ->whereNull('public_action_used_at')
            ->update(['public_action_used_at' => now()]);

        if ($updated !== 1) {
            abort(410);
        }
    }

    private function hasCurrentPublicActionToken(Booking $booking): bool
    {
        $providedToken = (string) request()->query('token', '');

        return $providedToken !== '' && hash_equals($booking->token, $providedToken);
    }

    private function waitingView(Booking $booking): View
    {
        $booking->load(['guest:id,name', 'room:id,name']);
        $latestChangeRequest = $booking->changeRequests()->latest()->first();

        return view('booking-actions.waiting', compact('booking', 'latestChangeRequest'));
    }

    private function availableRoomTotal(
        Booking $booking,
        CarbonImmutable $checkIn,
        CarbonImmutable $checkOut,
    ): float {
        return DB::transaction(function () use ($booking, $checkIn, $checkOut): float {
            $room = $booking->room()->lockForUpdate()->firstOrFail();
            $hasConflict = Booking::query()
                ->where('room_id', $room->getKey())
                ->whereIn('status', ['confirmed', 'checked_in'])
                ->whereDate('check_in', '<', $checkOut->toDateString())
                ->whereDate('check_out', '>', $checkIn->toDateString())
                ->whereKeyNot($booking->getKey())
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'new_check_in' => 'Kamar sudah memiliki booking pada rentang tanggal baru tersebut.',
                ]);
            }

            return (float) $room->price * (int) $checkIn->diffInDays($checkOut);
        });
    }
}
