<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tindakan booking · RanahStay</title>
    @vite(['resources/css/app.css', 'resources/js/ui-effects.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <main class="mx-auto max-w-3xl space-y-6 px-4 py-8">
        <header class="rounded-xl bg-emerald-900 p-6 text-white">
            <p class="text-sm text-emerald-100">{{ $booking->room->name }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $booking->guest->name }}, kelola booking Anda</h1>
            <p class="mt-2 text-sm text-emerald-100">Kode {{ $booking->code }} · {{ $booking->check_in }} sampai {{ $booking->check_out }}</p>
        </header>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($bmkgStatus['extended_reschedule_active'])
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5">
                <h2 class="font-semibold text-amber-900">Mode bencana dikonfirmasi operator sedang aktif</h2>
                <p class="mt-1 text-sm text-amber-800">Pergeseran tanggal di atas batas normal dan pembatalan bencana dapat diajukan, menunggu persetujuan admin.</p>
            </section>
        @elseif ($bmkgStatus['alerts'] !== [])
            <section class="rounded-xl border border-sky-200 bg-sky-50 p-5">
                <h2 class="font-semibold text-sky-900">Peringatan cuaca BMKG sedang dipantau</h2>
                <p class="mt-1 text-sm text-sky-800">Ada peringatan cuaca tingkat provinsi. Kebijakan normal tetap berlaku sampai operator mengonfirmasi bahwa lokasi penginapan terdampak.</p>
            </section>
        @endif

        @if ($booking->status !== 'confirmed')
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-700">Tindakan hanya tersedia selama booking berstatus confirmed. Status saat ini: {{ ucfirst(str_replace('_', ' ', $booking->status)) }}.</p>
            </section>
        @elseif ($hasPendingRequest)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5">
                <p class="text-sm text-amber-900">Sudah ada permintaan yang menunggu persetujuan admin. Tunggu hasil peninjauan sebelum mengajukan tindakan lain.</p>
            </section>
        @else
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Ajukan tindakan</h2>
                <p class="mt-1 text-sm text-slate-500">Semua permintaan ditinjau admin. Refund dihitung sebagai estimasi dan ditransfer manual.</p>

                <form method="POST" action="{{ $actionUrl }}" class="mt-5 space-y-5">
                    @csrf

                    <fieldset class="space-y-3">
                        <legend class="text-sm font-medium">Pilih tindakan</legend>
                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                            <input name="action_type" type="radio" value="cancel" @checked(old('action_type') === 'cancel') required class="mt-1 text-emerald-700">
                            <span>
                                <span class="block font-medium">Batalkan booking</span>
                                <span class="mt-1 block text-sm text-slate-500">
                                    Pribadi: refund {{ $propertySettings->user_cancellation_refund_percent }}%.
                                    Bencana alam: refund {{ $propertySettings->disaster_refund_percent }}%.
                                    Hanya dapat diajukan setelah mode bencana dikonfirmasi operator.
                                </span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                            <input name="action_type" type="radio" value="reschedule" @checked(old('action_type') === 'reschedule') required class="mt-1 text-emerald-700">
                            <span>
                                <span class="block font-medium">Ubah tanggal menginap</span>
                                <span class="mt-1 block text-sm text-slate-500">
                                    Pergeseran normal maksimal {{ $propertySettings->max_reschedule_shift_days }} hari.
                                </span>
                            </span>
                        </label>
                    </fieldset>
                    @error('action_type') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

                    <fieldset id="cancellation-reason-field" @if (old('action_type') !== 'cancel') hidden disabled @endif>
                        <label for="cancellation_reason" class="mb-1 block text-sm font-medium">Alasan pembatalan</label>
                        <select id="cancellation_reason" name="cancellation_reason" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Pilih jika membatalkan</option>
                            <option value="personal" @selected(old('cancellation_reason') === 'personal')>Keinginan pribadi</option>
                            <option value="disaster" @selected(old('cancellation_reason') === 'disaster') @disabled(! $canRequestDisasterCancellation)>
                                Bencana alam
                                @if (! $canRequestDisasterCancellation)
                                    (menunggu konfirmasi mode bencana oleh operator)
                                @endif
                            </option>
                        </select>
                        @error('cancellation_reason') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </fieldset>

                    <fieldset id="reschedule-dates" @if (old('action_type') !== 'reschedule') hidden disabled @endif class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_check_in" class="mb-1 block text-sm font-medium">Check-in baru</label>
                            <input id="new_check_in" name="new_check_in" type="date" min="{{ now()->toDateString() }}" value="{{ old('new_check_in') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @error('new_check_in') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="new_check_out" class="mb-1 block text-sm font-medium">Check-out baru</label>
                            <input id="new_check_out" name="new_check_out" type="date" min="{{ now()->toDateString() }}" value="{{ old('new_check_out') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @error('new_check_out') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 font-semibold text-white hover:bg-emerald-800">Kirim permintaan</button>
                </form>
            </section>
        @endif

        @if ($latestChangeRequests->isNotEmpty())
            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-lg font-semibold">Riwayat permintaan</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($latestChangeRequests as $changeRequest)
                        <li class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-3 text-sm last:border-0">
                            <span>{{ $changeRequest->action_type === 'cancel' ? 'Pembatalan' : 'Reschedule' }}</span>
                            <span class="font-medium">{{ ucfirst($changeRequest->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <footer class="text-center text-xs text-slate-500">
            Peringatan dini cuaca dari BMKG · Pengecekan konektivitas jalan tetap diverifikasi admin.
        </footer>
    </main>
    <script>
        const actionTypeInputs = document.querySelectorAll('input[name="action_type"]');
        const cancellationReasonField = document.getElementById('cancellation-reason-field');
        const cancellationReasonSelect = document.getElementById('cancellation_reason');
        const rescheduleDates = document.getElementById('reschedule-dates');

        function updateActionFields() {
            const selectedAction = document.querySelector('input[name="action_type"]:checked');
            const isCancel = selectedAction !== null && selectedAction.value === 'cancel';
            const isReschedule = selectedAction !== null && selectedAction.value === 'reschedule';

            if (cancellationReasonField) {
                cancellationReasonField.hidden = !isCancel;
                cancellationReasonField.disabled = !isCancel;
            }

            if (!isCancel && cancellationReasonSelect) {
                cancellationReasonSelect.value = '';
            }

            if (rescheduleDates) {
                rescheduleDates.hidden = !isReschedule;
                rescheduleDates.disabled = !isReschedule;
            }
        }

        actionTypeInputs.forEach((input) => {
            input.addEventListener('change', updateActionFields);
        });

        updateActionFields();
    </script>
</body>
</html>
