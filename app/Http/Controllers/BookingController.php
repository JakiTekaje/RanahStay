<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBookingRequest;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\PropertySetting;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::query()
            ->with(['guest:id,name', 'room:id,name'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('bookings.index', compact('bookings'));
    }

    public function create(): View
    {
        return $this->formView(new Booking);
    }

    public function store(SaveBookingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = 'confirmed';
        $booking = $this->persistBooking($data);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil dibuat.');
    }

    public function show(Booking $booking): View
    {
        $booking->load(['guest:id,name,phone', 'room:id,name,price']);
        $hasPendingChangeRequest = $booking->changeRequests()
            ->where('status', 'pending')
            ->exists();
        $canIssuePublicActionLink = $booking->status === 'confirmed'
            && $booking->public_action_used_at !== null
            && ! $hasPendingChangeRequest;
        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => config('app.name'),
                'property_province' => 'Sumatera Barat',
            ],
        );
        $publicActionUrl = null;

        if ($booking->public_action_used_at === null) {
            $publicActionPath = URL::temporarySignedRoute(
                'public.booking-actions.show',
                now()->addHours((int) $propertySettings->public_action_link_hours),
                [
                    'booking' => $booking->getKey(),
                    'token' => $booking->token,
                ],
                absolute: false,
            );
            $publicActionUrl = URL::to($publicActionPath);
        }

        $invoiceUrl = $booking->publicInvoiceUrl();
        $checkInLabel = Carbon::parse($booking->check_in)->locale('id')->translatedFormat('j F Y');
        $checkOutLabel = Carbon::parse($booking->check_out)->locale('id')->translatedFormat('j F Y');
        $bookingWhatsappMessage = sprintf(
            "Halo %s, terima kasih telah memesan di %s.\n\nDetail pesanan Anda:\nKode booking: %s\nKamar: %s\nCheck-in: %s\nCheck-out: %s\nTotal: Rp%s\n\nLink invoice pesanan Anda:\n%s\n\nTerima kasih.",
            $booking->guest->name,
            $propertySettings->property_name,
            $booking->code,
            $booking->room->name,
            $checkInLabel,
            $checkOutLabel,
            number_format((float) $booking->total, 0, ',', '.'),
            $invoiceUrl,
        );
        $guestWhatsappUrl = $booking->guest->whatsappUrl($bookingWhatsappMessage);
        $disasterWhatsappUrl = null;

        $hasActiveWeatherAlert = ($propertySettings->active_bmkg_alerts ?? []) !== [];

        if ($propertySettings->disaster_mode_active
            && $hasActiveWeatherAlert
            && $booking->status === 'confirmed'
            && $publicActionUrl !== null) {
            $suggestedCheckInLabel = Carbon::parse($booking->check_in)
                ->addDay()
                ->locale('id')
                ->translatedFormat('j F Y');
            $disasterMessage = sprintf(
                "Halo %s, kami menginformasikan bahwa cuaca di %s sedang tidak mendukung dan terjadi bencana alam. Untuk kenyamanan Anda, kami sarankan menggeser check-in Anda dari %s ke %s.\n\nSilakan konfirmasi melalui link berikut:\n%s\n\nLink invoice pesanan Anda:\n%s\n\nTerima kasih.",
                $booking->guest->name,
                $propertySettings->property_province,
                $checkInLabel,
                $suggestedCheckInLabel,
                $publicActionUrl,
                $invoiceUrl,
            );
            $disasterWhatsappUrl = $booking->guest->whatsappUrl($disasterMessage);
        }

        return view('bookings.show', compact(
            'booking',
            'publicActionUrl',
            'hasPendingChangeRequest',
            'canIssuePublicActionLink',
            'invoiceUrl',
            'guestWhatsappUrl',
            'disasterWhatsappUrl',
        ));
    }

    public function issuePublicActionLink(Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'booking' => 'Tautan baru hanya dapat diterbitkan untuk booking berstatus confirmed.',
            ]);
        }

        if ($booking->public_action_used_at === null) {
            throw ValidationException::withMessages([
                'booking' => 'Tautan aktif belum digunakan.',
            ]);
        }

        if ($booking->changeRequests()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'booking' => 'Tunggu sampai permintaan pelanggan diproses sebelum menerbitkan tautan baru.',
            ]);
        }

        $booking->forceFill([
            'token' => Str::random(64),
            'public_action_used_at' => null,
        ])->save();

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Tautan konfirmasi baru berhasil diterbitkan.');
    }

    public function edit(Booking $booking): View
    {
        return $this->formView($booking);
    }

    public function update(SaveBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->persistBooking($request->validated(), $booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil diperbarui.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Booking berhasil dihapus.');
    }

    private function formView(Booking $booking): View
    {
        $guests = Guest::query()->orderBy('name')->get(['id', 'name', 'phone']);
        $rooms = Room::query()
            ->where('is_active', true)
            ->when($booking->exists, fn ($query) => $query->orWhereKey($booking->room_id))
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'is_active']);

        return view('bookings.form', compact('booking', 'guests', 'rooms'));
    }

    /**
     * @param  array{guest_id: int|string, room_id: int|string, check_in: string, check_out: string, status: string}  $data
     */
    private function persistBooking(array $data, ?Booking $booking = null): Booking
    {
        return DB::transaction(function () use ($data, $booking): Booking {
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);

            if (! $room->is_active && ($booking === null || (int) $booking->room_id !== (int) $room->getKey())) {
                throw ValidationException::withMessages([
                    'room_id' => 'Kamar yang dipilih sedang tidak aktif.',
                ]);
            }

            if (in_array($data['status'], ['confirmed', 'checked_in'], true)) {
                $conflictingBooking = Booking::query()
                    ->where('room_id', $room->getKey())
                    ->whereIn('status', ['confirmed', 'checked_in'])
                    ->whereDate('check_in', '<', $data['check_out'])
                    ->whereDate('check_out', '>', $data['check_in']);

                if ($booking !== null) {
                    $conflictingBooking->whereKeyNot($booking->getKey());
                }

                if ($conflictingBooking->exists()) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Kamar sudah memiliki booking pada rentang tanggal tersebut.',
                    ]);
                }
            }

            $datesChanged = $booking === null
                || (int) $booking->room_id !== (int) $room->getKey()
                || $booking->check_in !== $data['check_in']
                || $booking->check_out !== $data['check_out'];

            $total = $datesChanged
                ? $room->price * (int) Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out']))
                : $booking->total;

            $attributes = [
                'guest_id' => $data['guest_id'],
                'room_id' => $room->getKey(),
                'check_in' => $data['check_in'],
                'check_out' => $data['check_out'],
                'total' => $total,
                'status' => $data['status'],
                'checked_in_at' => $data['status'] === 'checked_in'
                    ? ($booking?->checked_in_at ?? now())
                    : null,
            ];

            if ($booking !== null) {
                $booking->update($attributes);

                return $booking;
            }

            return Booking::query()->create([
                ...$attributes,
                'code' => 'RS-'.Str::upper(Str::uuid()->toString()),
                'token' => Str::random(64),
            ]);
        });
    }
}
