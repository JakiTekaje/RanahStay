@extends('management-layout')

@section('title', 'Tamu')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Tamu</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola data dan kontak tamu.</p>
        </div>
        <a href="{{ route('guests.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah tamu</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Telepon</th>
                    <th class="px-4 py-3">Booking</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($guests as $guest)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $guest->name }}</td>
                        <td class="px-4 py-3">{{ $guest->phone }}</td>
                        <td class="px-4 py-3">{{ $guest->bookings_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('guests.show', $guest) }}" class="text-emerald-700 hover:underline">Detail</a>
                            <a href="{{ route('guests.edit', $guest) }}" class="ml-3 text-blue-700 hover:underline">Ubah</a>
                            <form method="POST" action="{{ route('guests.destroy', $guest) }}" class="ml-3 inline" onsubmit="return confirm('Hapus data tamu ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Belum ada tamu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $guests->links() }}</div>
@endsection
