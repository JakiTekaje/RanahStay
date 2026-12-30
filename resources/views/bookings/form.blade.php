@extends('management-layout')

@section('title', $booking->exists ? 'Ubah booking' : 'Tambah booking')

@section('content')
    <div class="mb-6">
        <a href="{{ route('bookings.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke booking</a>
        <h1 class="mt-3 text-2xl font-bold">{{ $booking->exists ? 'Ubah booking' : 'Tambah booking' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Total dihitung dari harga kamar dikali jumlah malam.</p>
    </div>

    <form method="POST" action="{{ $booking->exists ? route('bookings.update', $booking) : route('bookings.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($booking->exists)
            @method('PUT')
        @endif

        <div>
            <label for="guest_id" class="mb-1 block text-sm font-medium">Tamu</label>
            <select id="guest_id" name="guest_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Pilih tamu</option>
                @foreach ($guests as $guest)
                    <option value="{{ $guest->id }}" @selected((string) old('guest_id', $booking->guest_id) === (string) $guest->id)>
                        {{ $guest->name }} · {{ $guest->phone }}
                    </option>
                @endforeach
            </select>
            @error('guest_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="room_id" class="mb-1 block text-sm font-medium">Kamar</label>
            <select id="room_id" name="room_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Pilih kamar</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) old('room_id', $booking->room_id) === (string) $room->id)>
                        {{ $room->name }} · Rp{{ number_format($room->price, 0, ',', '.') }} per malam{{ $room->is_active ? '' : ' · nonaktif' }}
                    </option>
                @endforeach
            </select>
            @error('room_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="check_in" class="mb-1 block text-sm font-medium">Check-in</label>
                <input id="check_in" name="check_in" type="date" value="{{ old('check_in', $booking->check_in) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('check_in') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="check_out" class="mb-1 block text-sm font-medium">Check-out</label>
                <input id="check_out" name="check_out" type="date" value="{{ old('check_out', $booking->check_out) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('check_out') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($booking->exists)
            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach (['confirmed' => 'Dikonfirmasi', 'checked_in' => 'Sedang menginap', 'cancelled' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $booking->status ?? 'confirmed') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        @else
            <input type="hidden" name="status" value="confirmed">
            <p class="text-sm text-slate-500">Booking baru akan berstatus Dikonfirmasi setelah disimpan.</p>
        @endif

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan booking</button>
            <a href="{{ route('bookings.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        </div>
    </form>
@endsection
