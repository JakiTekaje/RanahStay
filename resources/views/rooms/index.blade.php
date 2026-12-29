@extends('management-layout')

@section('title', 'Kamar')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Kamar</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola tipe kamar dan tarif per malam.</p>
        </div>
        <a href="{{ route('rooms.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah kamar</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kapasitas</th>
                    <th class="px-4 py-3">Harga per malam</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Booking</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rooms as $room)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $room->name }}</td>
                        <td class="px-4 py-3">{{ $room->capacity }} orang</td>
                        <td class="whitespace-nowrap px-4 py-3">Rp{{ number_format($room->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $room->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">{{ $room->bookings_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('rooms.show', $room) }}" class="text-emerald-700 hover:underline">Detail</a>
                            <a href="{{ route('rooms.edit', $room) }}" class="ml-3 text-blue-700 hover:underline">Ubah</a>
                            <form method="POST" action="{{ route('rooms.destroy', $room) }}" class="ml-3 inline" onsubmit="return confirm('Hapus kamar ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada kamar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rooms->links() }}</div>
@endsection
