@extends('management-layout')

@section('title', 'Detail booking')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('bookings.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke booking</a>
            <h1 class="mt-3 text-2xl font-bold">Booking {{ $booking->code }}</h1>
        </div>
        <a href="{{ route('bookings.edit', $booking) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Ubah booking</a>
    </div>

    <dl class="grid max-w-3xl gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
        <div><dt class="text-sm text-slate-500">Tamu</dt><dd class="mt-1 font-medium">{{ $booking->guest->name }} · {{ $booking->guest->phone }}</dd></div>
        <div><dt class="text-sm text-slate-500">Kamar</dt><dd class="mt-1 font-medium">{{ $booking->room->name }}</dd></div>
        <div><dt class="text-sm text-slate-500">Check-in</dt><dd class="mt-1 font-medium">{{ $booking->check_in }}</dd></div>
        <div><dt class="text-sm text-slate-500">Check-out</dt><dd class="mt-1 font-medium">{{ $booking->check_out }}</dd></div>
        <div><dt class="text-sm text-slate-500">Total</dt><dd class="mt-1 font-medium">Rp{{ number_format((float) $booking->total, 0, ',', '.') }}</dd></div>
        <div><dt class="text-sm text-slate-500">Status</dt><dd class="mt-1 font-medium">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</dd></div>
    </dl>

    @if ($publicActionUrl !== null)
        <section class="mt-6 max-w-3xl rounded-xl border border-blue-200 bg-blue-50 p-6">
            <h2 class="text-lg font-semibold text-blue-900">Tautan tindakan privat untuk tamu</h2>
            <p class="mt-1 text-sm text-blue-800">Kirim tautan ini langsung kepada tamu. Tautan hanya dapat digunakan sekali setelah permintaan berhasil dikirim.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <input id="public-action-link" type="text" readonly value="{{ $publicActionUrl }}" class="min-w-0 flex-1 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm text-slate-700">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('public-action-link').value)" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Salin link</button>
            </div>
        </section>
    @else
        <section class="mt-6 max-w-3xl rounded-xl border border-slate-200 bg-slate-50 p-6">
            <h2 class="text-lg font-semibold text-slate-800">Tautan tindakan tidak aktif</h2>
            @if ($booking->status !== 'confirmed')
                <p class="mt-1 text-sm text-slate-600">Booking sudah tidak berstatus confirmed sehingga tautan pelanggan tidak dapat diterbitkan.</p>
            @elseif ($hasPendingChangeRequest)
                <p class="mt-1 text-sm text-slate-600">Permintaan pelanggan sedang menunggu konfirmasi admin. Tautan baru dapat diterbitkan setelah permintaan diproses.</p>
            @else
                <p class="mt-1 text-sm text-slate-600">Tautan sebelumnya sudah digunakan. Admin dapat menerbitkan tautan baru untuk konfirmasi ulang.</p>
            @endif
            @error('booking') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            @if ($canIssuePublicActionLink)
                <form method="POST" action="{{ route('bookings.public-action-link', $booking) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Terbitkan link baru</button>
                </form>
            @endif
        </section>
    @endif
@endsection
