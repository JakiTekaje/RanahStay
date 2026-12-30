<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $booking->code }} · {{ $propertySettings->property_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/ui-effects.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    @php
        $nights = max(1, (int) \Carbon\Carbon::parse($booking->check_in)->diffInDays(\Carbon\Carbon::parse($booking->check_out)));
        $checkInLabel = \Carbon\Carbon::parse($booking->check_in)->locale('id')->translatedFormat('j F Y');
        $checkOutLabel = \Carbon\Carbon::parse($booking->check_out)->locale('id')->translatedFormat('j F Y');
        $statusLabels = [
            'confirmed' => 'Terkonfirmasi',
            'checked_in' => 'Sedang menginap',
            'checked_out' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $statusLabel = $statusLabels[$booking->status] ?? ucfirst(str_replace('_', ' ', $booking->status));
    @endphp

    <main class="mx-auto max-w-3xl px-4 py-8">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-4 bg-emerald-900 p-6 text-white">
                <div>
                    <p class="text-sm text-emerald-100">{{ $propertySettings->property_name }}</p>
                    <h1 class="mt-1 text-2xl font-bold">Invoice Pesanan</h1>
                    <p class="mt-1 text-sm text-emerald-100">Kode invoice: {{ $booking->code }}</p>
                </div>
                <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">{{ $statusLabel }}</span>
            </header>

            <div class="grid gap-6 p-6 sm:grid-cols-2">
                <section>
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ditagihkan kepada</h2>
                    <p class="mt-2 font-semibold text-slate-900">{{ $booking->guest->name }}</p>
                    <p class="text-sm text-slate-600">{{ $booking->guest->phone }}</p>
                </section>
                <section class="sm:text-right">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diterbitkan oleh</h2>
                    <p class="mt-2 font-semibold text-slate-900">{{ $propertySettings->property_name }}</p>
                    @if ($propertySettings->address)
                        <p class="text-sm text-slate-600">{{ $propertySettings->address }}</p>
                    @endif
                    @if ($propertySettings->contact_phone)
                        <p class="text-sm text-slate-600">{{ $propertySettings->contact_phone }}</p>
                    @endif
                    @if ($propertySettings->contact_email)
                        <p class="text-sm text-slate-600">{{ $propertySettings->contact_email }}</p>
                    @endif
                </section>
            </div>

            <div class="overflow-x-auto px-6">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Deskripsi</th>
                            <th class="px-3 py-2 font-semibold">Harga / malam</th>
                            <th class="px-3 py-2 font-semibold">Durasi</th>
                            <th class="px-3 py-2 text-right font-semibold">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $booking->room->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Check-in {{ $checkInLabel }} · Check-out {{ $checkOutLabel }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-700">Rp{{ number_format((float) $booking->room->price, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-700">{{ $nights }} malam</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-medium text-slate-900">Rp{{ number_format((float) $booking->total, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-6">
                <p class="max-w-sm text-xs leading-5 text-slate-500">
                    Invoice ini dibuat otomatis berdasarkan data booking di sistem {{ $propertySettings->property_name }}.
                </p>
                <div class="text-right">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total tagihan</p>
                    <p class="text-2xl font-bold text-emerald-900">Rp{{ number_format((float) $booking->total, 0, ',', '.') }}</p>
                </div>
            </div>
        </article>
    </main>
</body>
</html>
