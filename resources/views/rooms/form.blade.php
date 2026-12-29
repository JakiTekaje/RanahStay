@extends('management-layout')

@section('title', $room->exists ? 'Ubah kamar' : 'Tambah kamar')

@section('content')
    <div class="mb-6">
        <a href="{{ route('rooms.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke kamar</a>
        <h1 class="mt-3 text-2xl font-bold">{{ $room->exists ? 'Ubah kamar' : 'Tambah kamar' }}</h1>
    </div>

    <form method="POST" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($room->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Nama kamar</label>
            <input id="name" name="name" type="text" value="{{ old('name', $room->name) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="capacity" class="mb-1 block text-sm font-medium">Kapasitas (orang)</label>
                <input id="capacity" name="capacity" type="number" min="1" max="255" value="{{ old('capacity', $room->capacity) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('capacity') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="price" class="mb-1 block text-sm font-medium">Harga per malam (rupiah)</label>
                <input id="price" name="price" type="number" min="0" step="1" value="{{ old('price', $room->price) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('price') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm font-medium">
            <input name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $room->exists ? $room->is_active : true)) class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
            Kamar aktif
        </label>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan kamar</button>
            <a href="{{ route('rooms.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        </div>
    </form>
@endsection
