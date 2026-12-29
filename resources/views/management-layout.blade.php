<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · RanahStay</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('dashboard') }}" class="text-xl font-bold text-emerald-800">RanahStay</a>

            <nav class="flex flex-wrap items-center gap-4 text-sm font-medium">
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-emerald-700">Dashboard</a>
                <a href="{{ route('bookings.index') }}" class="text-slate-600 hover:text-emerald-700">Booking</a>
                <a href="{{ route('ai-risk.index') }}" class="text-slate-600 hover:text-emerald-700">AI Risk</a>
                <a href="{{ route('rooms.index') }}" class="text-slate-600 hover:text-emerald-700">Kamar</a>
                <a href="{{ route('guests.index') }}" class="text-slate-600 hover:text-emerald-700">Tamu</a>
                <a href="{{ route('reports.index') }}" class="text-slate-600 hover:text-emerald-700">Laporan</a>
                <a href="{{ route('booking-change-requests.index') }}" class="text-slate-600 hover:text-emerald-700">Permintaan tamu</a>
                <a href="{{ route('settings.index') }}" class="text-slate-600 hover:text-emerald-700">Pengaturan</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-red-600 hover:text-red-700">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
