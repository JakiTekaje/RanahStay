@extends('management-layout')

@section('title', 'AI Risk Intelligence')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">AI Risk Intelligence</h1>
        <p class="mt-1 text-sm text-slate-500">Pemantauan peringatan cuaca BMKG untuk {{ $bmkgStatus['province'] }}.</p>
    </div>

    <section class="max-w-4xl rounded-xl border {{ $bmkgStatus['alerts'] === [] ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50' }} p-6" role="status">
        <h2 class="text-lg font-semibold">Sinyal peringatan dini BMKG</h2>

        @if ($bmkgStatus['error'])
            <p class="mt-2 text-sm leading-6 text-amber-800">{{ $bmkgStatus['error'] }}</p>
        @elseif ($bmkgStatus['alerts'] === [])
            <p class="mt-2 text-sm leading-6 text-slate-600">Tidak ada peringatan cuaca aktif pada pemeriksaan terakhir.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($bmkgStatus['alerts'] as $alert)
                    <li class="rounded-lg border border-amber-200 bg-white p-4">
                        <p class="font-semibold text-amber-900">{{ $alert['title'] }}</p>
                        <p class="mt-1 text-sm text-amber-800">{{ $alert['description'] }}</p>
                        <p class="mt-2 text-xs text-slate-500">Terbit: {{ $alert['published_at'] }}</p>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="mt-5 text-xs leading-5 text-slate-500">
            Data bersumber dari
            <a href="https://www.bmkg.go.id/data/cap" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">peringatan dini cuaca CAP BMKG</a>.
            Ini bukan model AI dan tidak mencakup semua jenis bencana maupun status jalan.
        </p>
    </section>
@endsection
