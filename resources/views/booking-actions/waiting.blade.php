<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status permintaan booking · RanahStay</title>
    @vite(['resources/css/app.css', 'resources/js/ui-effects.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <main class="mx-auto max-w-3xl space-y-6 px-4 py-8">
        <header class="rounded-xl bg-emerald-900 p-6 text-white">
            <p class="text-sm text-emerald-100">{{ $booking->room->name }}</p>
            <h1 class="mt-1 text-2xl font-bold">Status permintaan booking</h1>
            <p class="mt-2 text-sm text-emerald-100">Kode {{ $booking->code }}</p>
        </header>

        <section class="rounded-xl border border-amber-200 bg-amber-50 p-6">
            @if ($latestChangeRequest?->status === 'pending')
                <h2 class="text-lg font-semibold text-amber-900">Menunggu konfirmasi admin</h2>
                <p class="mt-2 text-sm text-amber-800">Permintaan Anda sudah diterima dan sedang ditinjau admin.</p>
            @elseif ($latestChangeRequest?->status === 'approved')
                <h2 class="text-lg font-semibold text-emerald-900">Permintaan disetujui</h2>
                <p class="mt-2 text-sm text-emerald-800">Admin sudah memproses permintaan Anda. Tautan ini hanya dapat digunakan sekali.</p>
            @elseif ($latestChangeRequest?->status === 'rejected')
                <h2 class="text-lg font-semibold text-slate-900">Permintaan ditolak</h2>
                <p class="mt-2 text-sm text-slate-700">Admin sudah memproses permintaan Anda. Hubungi admin jika ingin meminta tautan baru.</p>
            @else
                <h2 class="text-lg font-semibold text-amber-900">Menunggu konfirmasi admin</h2>
                <p class="mt-2 text-sm text-amber-800">Permintaan Anda sudah diterima. Tunggu informasi lebih lanjut dari admin.</p>
            @endif

            <p class="mt-4 text-sm text-slate-600">Untuk mengajukan konfirmasi ulang, gunakan tautan baru yang diberikan admin.</p>
        </section>
    </main>
</body>
</html>
