@extends('management-layout')

@section('title', 'Laporan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Laporan Booking</h1>
        <p class="mt-1 text-sm text-slate-500">Ringkasan berdasarkan data booking di database.</p>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan booking">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total booking</p>
            <p class="mt-2 text-2xl font-bold">{{ $bookingSummary->total_bookings }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Dikonfirmasi</p>
            <p class="mt-2 text-2xl font-bold">{{ $bookingSummary->confirmed_bookings }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Sedang menginap</p>
            <p class="mt-2 text-2xl font-bold">{{ $bookingSummary->checked_in_bookings }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Dibatalkan</p>
            <p class="mt-2 text-2xl font-bold">{{ $bookingSummary->cancelled_bookings }}</p>
        </article>
    </section>

    <section class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-5">
        <p class="text-sm text-emerald-800">Nilai booking aktif (dikonfirmasi dan sedang menginap)</p>
        <p class="mt-2 text-2xl font-bold text-emerald-900">Rp{{ number_format((float) $bookingSummary->active_booking_value, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-emerald-700">Ini nilai reservasi, bukan jumlah pembayaran yang sudah diterima.</p>
    </section>

    <section class="mt-8">
        <h2 class="mb-4 text-lg font-semibold">10 booking terbaru</h2>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Tamu</th>
                        <th class="px-4 py-3">Kamar</th>
                        <th class="px-4 py-3">Check-in</th>
                        <th class="px-4 py-3">Check-out</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentBookings as $booking)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ $booking->code }}</td>
                            <td class="px-4 py-3">{{ $booking->guest->name }}</td>
                            <td class="px-4 py-3">{{ $booking->room->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $booking->check_in }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $booking->check_out }}</td>
                            <td class="whitespace-nowrap px-4 py-3">Rp{{ number_format((float) $booking->total, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada data booking.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
