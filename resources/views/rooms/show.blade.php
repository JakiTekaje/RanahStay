@extends('management-layout')

@section('title', 'Detail kamar')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('rooms.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke kamar</a>
            <h1 class="mt-3 text-2xl font-bold">{{ $room->name }}</h1>
        </div>
        <a href="{{ route('rooms.edit', $room) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Ubah kamar</a>
    </div>

    <dl class="grid max-w-3xl gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
        <div><dt class="text-sm text-slate-500">Kapasitas</dt><dd class="mt-1 font-medium">{{ $room->capacity }} orang</dd></div>
        <div><dt class="text-sm text-slate-500">Harga per malam</dt><dd class="mt-1 font-medium">Rp{{ number_format($room->price, 0, ',', '.') }}</dd></div>
        <div><dt class="text-sm text-slate-500">Status</dt><dd class="mt-1 font-medium">{{ $room->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
        <div><dt class="text-sm text-slate-500">Jumlah booking</dt><dd class="mt-1 font-medium">{{ $room->bookings_count }}</dd></div>
    </dl>
@endsection
