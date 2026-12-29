@extends('management-layout')

@section('title', 'Booking')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Booking</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola reservasi kamar.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah booking</a>
    </div>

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
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-emerald-800">{{ $booking->code }}</td>
                        <td class="px-4 py-3">{{ $booking->guest->name }}</td>
                        <td class="px-4 py-3">{{ $booking->room->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $booking->check_in }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $booking->check_out }}</td>
                        <td class="whitespace-nowrap px-4 py-3">Rp{{ number_format((float) $booking->total, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('bookings.show', $booking) }}" class="text-emerald-700 hover:underline">Detail</a>
                            <a href="{{ route('bookings.edit', $booking) }}" class="ml-3 text-blue-700 hover:underline">Ubah</a>
                            <form method="POST" action="{{ route('bookings.destroy', $booking) }}" class="ml-3 inline" onsubmit="return confirm('Hapus booking ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada booking.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection
