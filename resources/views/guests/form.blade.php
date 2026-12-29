@extends('management-layout')

@section('title', $guest->exists ? 'Ubah tamu' : 'Tambah tamu')

@section('content')
    <div class="mb-6">
        <a href="{{ route('guests.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke tamu</a>
        <h1 class="mt-3 text-2xl font-bold">{{ $guest->exists ? 'Ubah data tamu' : 'Tambah tamu' }}</h1>
    </div>

    <form method="POST" action="{{ $guest->exists ? route('guests.update', $guest) : route('guests.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($guest->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $guest->name) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">Nomor telepon</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $guest->phone) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @error('phone') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan tamu</button>
            <a href="{{ route('guests.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        </div>
    </form>
@endsection
