<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permintaan tersimpan · RanahStay</title>
    @vite(['resources/css/app.css', 'resources/js/ui-effects.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <main class="mx-auto max-w-xl px-4 py-12">
        <section class="rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-800">✓</div>
            <h1 class="mt-4 text-2xl font-bold">Permintaan sudah tersimpan</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Permintaan {{ $changeRequest->action_type === 'cancel' ? 'pembatalan' : 'reschedule' }} untuk booking
                <span class="font-semibold">{{ $booking->code }}</span> tersimpan dan menunggu persetujuan admin.
            </p>

            @if ($whatsappUrl)
                <p class="mt-4 text-sm leading-6 text-slate-600">
                    WhatsApp akan dibuka dengan pesan yang sudah terisi. Periksa pesannya lalu tekan <strong>Kirim</strong>
                    agar admin menerima pemberitahuan. Pesan WhatsApp tidak terkirim otomatis.
                </p>
                <a
                    id="open-whatsapp"
                    href="{{ $whatsappUrl }}"
                    class="mt-6 inline-flex rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800"
                >
                    Buka WhatsApp dan kirim pesan
                </a>
                <script>
                    window.setTimeout(() => {
                        window.location.assign({{ Illuminate\Support\Js::from($whatsappUrl) }})
                    }, 700)
                </script>
            @else
                <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-left text-sm text-amber-900" role="alert">
                    Nomor WhatsApp admin belum dikonfigurasi, jadi chat tidak dapat dibuka. Permintaan tetap tersimpan dan bisa diproses di halaman Permintaan Tamu.
                </p>
            @endif

            <p class="mt-6 text-xs text-slate-500">Kode booking: {{ $booking->code }} · Request #{{ $changeRequest->id }}</p>
        </section>
    </main>
</body>
</html>
