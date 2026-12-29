@extends('management-layout')

@section('title', 'Detail tamu')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('guests.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">← Kembali ke tamu</a>
            <h1 class="mt-3 text-2xl font-bold">{{ $guest->name }}</h1>
        </div>
        <a href="{{ route('guests.edit', $guest) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Ubah tamu</a>
    </div>

    <dl class="grid max-w-3xl gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
        <div><dt class="text-sm text-slate-500">Nomor telepon</dt><dd class="mt-1 font-medium">{{ $guest->phone }}</dd></div>
        <div><dt class="text-sm text-slate-500">Jumlah booking</dt><dd class="mt-1 font-medium">{{ $guest->bookings_count }}</dd></div>
    </dl>
@endsection
