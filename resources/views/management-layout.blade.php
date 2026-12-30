<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · RanahStay</title>
    @vite(['resources/css/app.css', 'resources/js/ui-effects.js'])
</head>
<body class="min-h-screen bg-[#f7f9f8] text-slate-800">
    @php
        $navigationItems = [
            ['name' => 'Dashboard', 'icon' => '🏠', 'route' => 'dashboard', 'active' => 'dashboard'],
            ['name' => 'Booking', 'icon' => '📋', 'route' => 'bookings.index', 'active' => 'bookings.*'],
            ['name' => 'Agen AI', 'icon' => '🤖', 'route' => 'ai-risk.index', 'active' => 'ai-risk.*'],
            ['name' => 'AI Risk Intelligence', 'icon' => '🧭', 'route' => 'ai-risk-center', 'active' => 'ai-risk-center'],
            ['name' => 'Peta Risiko', 'icon' => '🗺', 'route' => 'risk-map', 'active' => 'risk-map'],
            ['name' => 'Kamar & Ketersediaan', 'icon' => '🛏', 'route' => 'rooms.index', 'active' => 'rooms.*'],
            ['name' => 'Tamu', 'icon' => '👥', 'route' => 'guests.index', 'active' => 'guests.*'],
            ['name' => 'Laporan', 'icon' => '📊', 'route' => 'reports.index', 'active' => 'reports.*'],
            ['name' => 'Permintaan Tamu', 'icon' => '📩', 'route' => 'booking-change-requests.index', 'active' => 'booking-change-requests.*'],
            ['name' => 'Pengaturan', 'icon' => '⚙', 'route' => 'settings.index', 'active' => 'settings.*'],
        ];
    @endphp

    <div class="flex min-h-screen">
        <aside class="sticky top-0 flex h-screen w-16 shrink-0 flex-col overflow-y-auto bg-emerald-950 px-2 py-4 text-white shadow-xl shadow-emerald-950/10 md:w-64 md:px-4 md:py-6">
            <a href="{{ route('dashboard') }}" title="RanahStay" class="mb-6 flex items-center justify-center gap-3 border-b border-emerald-800 px-2 pb-6 md:justify-start">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-xl font-bold text-amber-300">🏠</span>
                <span class="hidden md:block">
                    <span class="block text-lg font-bold">RanahStay</span>
                    <span class="block text-xs text-emerald-100">Sistem Informasi Penginapan</span>
                </span>
            </a>

            <nav aria-label="Navigasi utama" class="flex-1 space-y-2">
                <p class="hidden px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-emerald-200 md:block">Menu Utama</p>
                @foreach ($navigationItems as $item)
                    <a href="{{ route($item['route']) }}" title="{{ $item['name'] }}" @class([
                        'flex items-center justify-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition md:justify-start',
                        'bg-emerald-700 text-white shadow-md shadow-emerald-950/20' => request()->routeIs($item['active']),
                        'text-emerald-100 hover:bg-emerald-800' => ! request()->routeIs($item['active']),
                    ]) @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                        <span class="w-6 text-center text-xl">{{ $item['icon'] }}</span>
                        <span class="hidden md:inline">{{ $item['name'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-emerald-800 pt-4">
                @csrf
                <button type="submit" title="Keluar" class="flex w-full items-center justify-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-red-200 transition hover:bg-emerald-800 md:justify-start">
                    <span class="w-6 text-center text-xl">🚪</span><span class="hidden md:inline">Keluar</span>
                </button>
            </form>

            <div class="mt-4 border-t border-emerald-800 pt-4">
                <div class="rounded-xl bg-emerald-900 p-3 md:p-4">
                    <p class="hidden text-sm font-semibold text-emerald-50 md:block">RanahStay</p>
                    <p class="hidden text-xs text-emerald-100 md:mt-1 md:block">Pengelolaan penginapan</p>
                    <span class="mx-auto block w-6 text-center text-xl md:hidden" aria-hidden="true">🏠</span>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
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
        </div>
    </div>
</body>
</html>
