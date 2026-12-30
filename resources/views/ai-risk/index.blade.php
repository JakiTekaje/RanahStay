@extends('management-layout')

@section('title', 'Agen AI & Risiko BMKG')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Agen AI Operasional &amp; Risiko Cuaca</h1>
            <p class="mt-1 text-sm text-slate-500">
                Beri perintah kepada agen AI untuk mengecek peringatan BMKG, mencari booking terdampak, mengecek kamar kosong, dan menyusun usulan sebelum Anda menyetujui.
            </p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $agentConfigured ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
            <span class="h-2 w-2 rounded-full {{ $agentConfigured ? 'bg-emerald-600' : 'bg-amber-600' }}"></span>
            {{ $agentConfigured ? 'Agen AI siap (Groq)' : 'GROQ_API_KEY belum dikonfigurasi' }}
        </span>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Left / main workspace: AI Agent --}}
        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Perintah ke Agen AI</h2>
                        <p class="mt-1 text-sm text-slate-500">Agen bekerja dalam mode baca saja saat menyusun rencana. Tidak ada tindakan yang dijalankan sebelum Anda menyetujui.</p>
                    </div>
                </div>

                <form id="agent-command-form" class="mt-4 space-y-4">
                    <div>
                        <label for="agent-command" class="sr-only">Perintah operator</label>
                        <textarea
                            id="agent-command"
                            name="command"
                            rows="3"
                            minlength="5"
                            maxlength="500"
                            required
                            placeholder="Contoh: tangani tamu yang terdampak cuaca besok"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-800 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-slate-500">Contoh cepat:</span>
                        <button type="button" data-prompt="Tangani tamu yang terdampak cuaca besok" class="prompt-chip rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100">
                            Tangani tamu terdampak cuaca besok
                        </button>
                        <button type="button" data-prompt="Cek peringatan BMKG dan booking 3 hari ke depan beserta kamar alternatif" class="prompt-chip rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100">
                            Cek booking 3 hari &amp; kamar alternatif
                        </button>
                        <button type="button" data-prompt="Periksa apakah mode bencana perlu dikonfirmasi dan siapkan draf pesan untuk tamu hari ini" class="prompt-chip rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100">
                            Evaluasi mode bencana hari ini
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p id="agent-error" class="hidden text-sm text-red-700" role="alert"></p>
                        <div class="ml-auto flex items-center gap-3">
                            <button
                                id="agent-submit-btn"
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span id="agent-submit-spinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                                <span id="agent-submit-label">Jalankan agen</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            {{-- Live running indicator --}}
            <section id="agent-live-progress" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/70 p-6" aria-live="polite">
                <div class="flex items-center gap-3">
                    <span class="h-5 w-5 animate-spin rounded-full border-2 border-emerald-300 border-t-emerald-700" aria-hidden="true"></span>
                    <div>
                        <h3 class="text-sm font-semibold text-emerald-950">Agen AI sedang bekerja…</h3>
                        <p class="text-xs text-emerald-800">Mengecek peringatan, mencari booking, memeriksa kamar kosong, dan menyusun usulan.</p>
                    </div>
                </div>
                <ol class="mt-4 grid gap-2 sm:grid-cols-2">
                    <li class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs text-slate-700">1. Mengecek peringatan BMKG &amp; cuaca</li>
                    <li class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs text-slate-700">2. Mencari booking terdampak</li>
                    <li class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs text-slate-700">3. Mengecek ketersediaan kamar</li>
                    <li class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs text-slate-700">4. Menyusun usulan untuk operator</li>
                </ol>
            </section>

            {{-- Active run display --}}
            <section id="agent-active-run" class="hidden space-y-6"></section>

            {{-- Recent run history --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Riwayat eksekusi agen</h2>
                <div id="agent-history" class="mt-3 space-y-2"></div>
            </section>
        </div>

        {{-- Right sidebar: BMKG & Disaster Mode Confirmation --}}
        <div class="space-y-6">
            <section class="rounded-2xl border {{ $bmkgStatus['disaster_mode_active'] ? 'border-red-300 bg-red-50' : ($bmkgStatus['requires_operator_confirmation'] ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-white') }} p-6 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Status mode bencana</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $bmkgStatus['disaster_mode_active'] ? 'bg-red-200 text-red-900' : ($bmkgStatus['requires_operator_confirmation'] ? 'bg-amber-200 text-amber-900' : 'bg-slate-200 text-slate-700') }}">
                        @if ($bmkgStatus['disaster_mode_active'])
                            Aktif
                        @elseif ($bmkgStatus['requires_operator_confirmation'])
                            Perlu konfirmasi
                        @else
                            Nonaktif
                        @endif
                    </span>
                </div>

                <p class="mt-2 text-sm leading-6 {{ $bmkgStatus['disaster_mode_active'] ? 'text-red-900' : ($bmkgStatus['requires_operator_confirmation'] ? 'text-amber-900' : 'text-slate-600') }}">
                    @if ($bmkgStatus['disaster_mode_active'])
                        Refund bencana dan perpanjangan reschedule sedang terbuka berdasarkan konfirmasi operator.
                        @if ($bmkgStatus['disaster_mode_confirmed_at'])
                            <span class="mt-1 block text-xs">
                                Dikonfirmasi {{ \Illuminate\Support\Carbon::parse($bmkgStatus['disaster_mode_confirmed_at'])->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB{{ $bmkgStatus['disaster_mode_confirmed_by_name'] ? ' oleh '.$bmkgStatus['disaster_mode_confirmed_by_name'] : '' }}.
                            </span>
                        @endif
                    @elseif ($bmkgStatus['requires_operator_confirmation'])
                        Ditemukan {{ count($bmkgStatus['alerts']) }} peringatan BMKG tingkat provinsi ({{ $bmkgStatus['province'] }}). Mode bencana <strong>tidak aktif otomatis</strong> — pastikan akses penginapan terdampak sebelum mengaktifkan.
                    @else
                        Kebijakan pembatalan dan reschedule normal sedang berlaku.
                    @endif
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($bmkgStatus['disaster_mode_active'])
                        <form method="POST" action="{{ route('settings.disaster-mode.deactivate') }}" onsubmit="return confirm('Nonaktifkan mode bencana dan kembalikan kebijakan normal?');">
                            @csrf
                            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                                Nonaktifkan mode bencana
                            </button>
                        </form>
                    @elseif ($bmkgStatus['status'] === 'available' && $bmkgStatus['alerts'] !== [])
                        <form method="POST" action="{{ route('settings.disaster-mode.confirm') }}" onsubmit="return confirm('Konfirmasi bahwa lokasi/akses penginapan terdampak dan aktifkan mode bencana?');">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-700 px-4 py-2 text-xs font-semibold text-white hover:bg-red-800">
                                Konfirmasi &amp; aktifkan mode bencana
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('settings.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Pengaturan kebijakan
                    </a>
                </div>
            </section>

            <section class="rounded-2xl border {{ $bmkgStatus['alerts'] === [] ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50' }} p-6 shadow-sm" role="status">
                <h2 class="text-base font-semibold text-slate-900">Sinyal peringatan dini BMKG</h2>
                <p class="mt-1 text-xs text-slate-500">Provinsi dipantau: {{ $bmkgStatus['province'] }}</p>

                @if ($bmkgStatus['error'])
                    <p class="mt-3 rounded-lg bg-amber-100 p-3 text-xs leading-5 text-amber-900">{{ $bmkgStatus['error'] }}</p>
                @elseif ($bmkgStatus['alerts'] === [])
                    <p class="mt-3 text-sm leading-6 text-slate-600">Tidak ada peringatan cuaca aktif pada pemeriksaan terakhir.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($bmkgStatus['alerts'] as $alert)
                            <li class="rounded-xl border border-amber-200 bg-white p-3.5">
                                <p class="text-sm font-semibold text-amber-900">{{ $alert['title'] }}</p>
                                <p class="mt-1 text-xs leading-5 text-amber-800">{{ $alert['description'] }}</p>
                                <p class="mt-2 text-[11px] text-slate-500">Terbit: {{ $alert['published_at'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-4 text-[11px] leading-5 text-slate-500">
                    Data bersumber dari
                    <a href="https://www.bmkg.go.id/data/cap" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">peringatan dini cuaca CAP BMKG</a>.
                    Sinyal BMKG di panel ini bukan model AI dan tidak mencakup semua jenis bencana maupun status jalan.
                </p>
            </section>
        </div>
    </div>

    <script id="ai-agent-config" type="application/json">{!! Illuminate\Support\Js::encode([
        'commandUrl' => route('ai-agent.commands.store', [], false),
        'approveUrlTemplate' => route('ai-agent.runs.approve', ['run' => '__RUN_ID__'], false),
        'rejectUrlTemplate' => route('ai-agent.runs.reject', ['run' => '__RUN_ID__'], false),
        'recentRuns' => $recentRuns,
    ]) !!}</script>

    <script>
        (() => {
            const config = JSON.parse(document.getElementById('ai-agent-config').textContent);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            const form = document.getElementById('agent-command-form');
            const commandInput = document.getElementById('agent-command');
            const submitBtn = document.getElementById('agent-submit-btn');
            const submitSpinner = document.getElementById('agent-submit-spinner');
            const submitLabel = document.getElementById('agent-submit-label');
            const errorEl = document.getElementById('agent-error');
            const liveProgress = document.getElementById('agent-live-progress');
            const activeRunEl = document.getElementById('agent-active-run');
            const historyEl = document.getElementById('agent-history');

            let recentRuns = Array.isArray(config.recentRuns) ? config.recentRuns : [];
            let activeRun = recentRuns[0] ?? null;

            const actionLabels = {
                send_action_link: 'Kirim tautan & WA',
                recommend_reschedule: 'Sarankan reschedule',
                confirm_disaster_mode: 'Konfirmasi mode bencana',
                monitor: 'Pantau saja',
            };

            const priorityBadge = (priority) => {
                if (priority === 'high') return '<span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-800">Prioritas tinggi</span>';
                if (priority === 'low') return '<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">Prioritas rendah</span>';
                return '<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Prioritas sedang</span>';
            };

            const runStatusBadge = (status) => {
                if (status === 'approved') return '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Disetujui</span>';
                if (status === 'rejected') return '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Ditolak</span>';
                return '<span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu persetujuan</span>';
            };

            const stepBadge = (status) => {
                if (status === 'completed') return '<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">✓</span>';
                if (status === 'warning') return '<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-800">!</span>';
                return '<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-red-100 text-xs font-bold text-red-800">×</span>';
            };

            const escapeHtml = (value) => String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');

            const formatDateTime = (iso) => {
                if (!iso) return '';
                const date = new Date(iso);
                return Number.isNaN(date.getTime())
                    ? iso
                    : date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
            };

            const showError = (message) => {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            };

            const clearError = () => {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            };

            const setLoading = (loading) => {
                submitBtn.disabled = loading;
                commandInput.disabled = loading;
                submitSpinner.classList.toggle('hidden', !loading);
                submitLabel.textContent = loading ? 'Memproses…' : 'Jalankan agen';
                liveProgress.classList.toggle('hidden', !loading);
            };

            const upsertRun = (run) => {
                recentRuns = [run, ...recentRuns.filter((item) => item.id !== run.id)].slice(0, 5);
                activeRun = run;
                renderHistory();
                renderActiveRun();
            };

            const renderHistory = () => {
                if (recentRuns.length === 0) {
                    historyEl.innerHTML = '<p class="text-sm text-slate-500">Belum ada perintah yang dijalankan.</p>';
                    return;
                }

                historyEl.innerHTML = recentRuns.map((run) => `
                    <button
                        type="button"
                        data-run-id="${escapeHtml(run.id)}"
                        class="history-item flex w-full items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left transition ${activeRun && activeRun.id === run.id ? 'border-emerald-300 bg-emerald-50/70' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100'}"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900">${escapeHtml(run.command)}</p>
                            <p class="mt-0.5 text-xs text-slate-500">${escapeHtml(formatDateTime(run.created_at))} · ${(run.steps ?? []).length} langkah · ${(run.proposals ?? []).length} usulan</p>
                        </div>
                        <div class="shrink-0">${runStatusBadge(run.status)}</div>
                    </button>
                `).join('');

                historyEl.querySelectorAll('.history-item').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const found = recentRuns.find((item) => item.id === btn.dataset.runId);
                        if (found) {
                            activeRun = found;
                            renderHistory();
                            renderActiveRun();
                        }
                    });
                });
            };

            const formatRupiah = (amount) => {
                const numeric = Number(amount);
                return Number.isFinite(numeric) ? `Rp${numeric.toLocaleString('id-ID')}` : '-';
            };

            const detailLabels = {
                bmkg_status: 'Status BMKG',
                alert_count: 'Jumlah peringatan',
                alerts: 'Daftar peringatan',
                disaster_mode_active: 'Mode bencana',
                property_access_reopened: 'Akses penginapan',
                property_name: 'Nama penginapan',
                property_province: 'Provinsi BMKG',
                user_cancellation_refund_percent: 'Refund pembatalan pribadi',
                disaster_refund_percent: 'Refund bencana alam',
                max_reschedule_shift_days: 'Maks. pergeseran reschedule',
                public_action_link_hours: 'Masa berlaku link tamu',
                start_date: 'Tanggal mulai',
                end_date: 'Tanggal selesai',
                count: 'Jumlah booking',
                codes: 'Kode booking',
                check_in: 'Check-in',
                check_out: 'Check-out',
                nights: 'Durasi',
                available_rooms: 'Kamar tersedia',
                occupied_count: 'Kamar terisi',
                proposal_count: 'Jumlah usulan',
                executed_count: 'Tindakan dijalankan',
                contact_count: 'Kontak disiapkan',
                keyword: 'Kata kunci',
                status: 'Status',
                total_amount: 'Total nilai booking',
            };

            const formatStatusLabel = (status) => {
                const map = {
                    available: 'Terhubung',
                    unavailable: 'Tidak tersedia',
                    confirmed: 'Dikonfirmasi',
                    checked_in: 'Check-in',
                    checked_out: 'Selesai',
                    cancelled: 'Dibatalkan',
                    all: 'Semua',
                };
                return map[status] ?? String(status ?? '-');
            };

            const formatDetailValue = (key, value) => {
                if (value === null || value === undefined || value === '') return '-';
                if (key === 'disaster_mode_active') return value ? 'Aktif (dikonfirmasi operator)' : 'Nonaktif';
                if (key === 'property_access_reopened') return value ? 'Sudah terbuka' : 'Belum pulih';
                if (key === 'bmkg_status') return formatStatusLabel(value);
                if (key.endsWith('_percent')) return `${value}%`;
                if (key === 'max_reschedule_shift_days') return `${value} hari`;
                if (key === 'public_action_link_hours') return `${value} jam`;
                if (key === 'nights') return `${value} malam`;
                if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
                if (Array.isArray(value)) return value.length ? value.join(', ') : '-';
                if (typeof value === 'object') {
                    return Object.entries(value)
                        .map(([k, v]) => `${k}: ${v}`)
                        .join(' · ');
                }
                return String(value);
            };

            const renderKvTable = (rows) => `
                <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Parameter</th>
                                <th class="px-3 py-2 font-semibold">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            ${rows.map(([label, val]) => `
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-600">${escapeHtml(label)}</td>
                                    <td class="px-3 py-2 text-slate-900">${escapeHtml(val)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;

            const renderStepDetailsTable = (step) => {
                const details = step.details;
                if (!details || typeof details !== 'object' || Object.keys(details).length === 0) {
                    return '';
                }

                if (step.tool === 'check_weather_and_alerts') {
                    const tomorrow = details.tomorrow;
                    const rows = [
                        ['Status BMKG', formatStatusLabel(details.bmkg_status)],
                        ['Jumlah peringatan', `${details.alert_count ?? 0}`],
                        ['Mode bencana', details.disaster_mode_active ? 'Aktif (dikonfirmasi operator)' : 'Belum aktif'],
                    ];
                    if (tomorrow && typeof tomorrow === 'object') {
                        rows.push(['Prakiraan besok', `${tomorrow.date ?? '-'} · ${tomorrow.condition ?? '-'}`]);
                        rows.push(['Suhu besok', `${tomorrow.temperature_min ?? '-'}°C – ${tomorrow.temperature_max ?? '-'}°C`]);
                        rows.push(['Peluang hujan', tomorrow.precipitation_probability !== null && tomorrow.precipitation_probability !== undefined ? `${tomorrow.precipitation_probability}%` : '-']);
                    }
                    const alerts = Array.isArray(details.alerts) ? details.alerts : [];
                    const alertsHtml = alerts.length > 0 ? `
                        <div class="mt-2 overflow-x-auto rounded-lg border border-amber-200 bg-white">
                            <table class="min-w-full divide-y divide-amber-100 text-left text-xs">
                                <thead class="bg-amber-50 text-amber-900">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">#</th>
                                        <th class="px-3 py-2 font-semibold">Peringatan BMKG Aktif</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-amber-100">
                                    ${alerts.map((title, idx) => `
                                        <tr>
                                            <td class="w-10 px-3 py-2 text-amber-700">${idx + 1}</td>
                                            <td class="px-3 py-2 text-slate-900">${escapeHtml(title)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : '';
                    return renderKvTable(rows) + alertsHtml;
                }

                if (step.tool === 'find_affected_bookings' || step.tool === 'search_bookings') {
                    const metaRows = [];
                    if (step.tool === 'search_bookings') {
                        metaRows.push(['Kata kunci', details.keyword ?? '-']);
                        metaRows.push(['Status', formatStatusLabel(details.status)]);
                        metaRows.push(['Total nilai booking', formatRupiah(details.total_amount)]);
                    }
                    metaRows.push(['Rentang tanggal', `${details.start_date ?? '-'} s.d. ${details.end_date ?? '-'}`]);
                    metaRows.push([step.tool === 'search_bookings' ? 'Jumlah booking' : 'Jumlah booking aktif', `${details.count ?? 0}`]);
                    const meta = renderKvTable(metaRows);
                    if (Array.isArray(details.bookings) && details.bookings.length > 0) {
                        return meta + `
                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Kode</th>
                                            <th class="px-3 py-2 font-semibold">Tamu</th>
                                            <th class="px-3 py-2 font-semibold">Kamar</th>
                                            <th class="px-3 py-2 font-semibold">Check-in</th>
                                            <th class="px-3 py-2 font-semibold">Check-out</th>
                                            <th class="px-3 py-2 font-semibold">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${details.bookings.map((b) => `
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-2 font-mono text-slate-800">${escapeHtml(b.code)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-900">${escapeHtml(b.guest_name)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(b.room_name)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(b.check_in)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(b.check_out)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(formatStatusLabel(b.status))}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    }
                    if (Array.isArray(details.codes) && details.codes.length > 0) {
                        return meta + `
                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">#</th>
                                            <th class="px-3 py-2 font-semibold">Kode Booking</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${details.codes.map((code, idx) => `
                                            <tr>
                                                <td class="w-10 px-3 py-2 text-slate-500">${idx + 1}</td>
                                                <td class="px-3 py-2 font-mono text-slate-900">${escapeHtml(code)}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    }
                    return meta;
                }

                if (step.tool === 'check_room_availability') {
                    const metaRows = [
                        ['Rentang tanggal', `${details.check_in ?? '-'} s.d. ${details.check_out ?? '-'}`],
                        ['Kamar terisi', `${details.occupied_count ?? 0}`],
                    ];
                    if (details.nights) {
                        metaRows.splice(1, 0, ['Durasi', `${details.nights} malam`]);
                    }
                    const meta = renderKvTable(metaRows);
                    if (Array.isArray(details.rooms) && details.rooms.length > 0) {
                        return meta + `
                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Kamar Tersedia</th>
                                            <th class="px-3 py-2 font-semibold">Kapasitas</th>
                                            <th class="px-3 py-2 font-semibold">Harga / Malam</th>
                                            <th class="px-3 py-2 font-semibold">Estimasi Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${details.rooms.map((r) => `
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-900">${escapeHtml(r.name)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(r.capacity)} tamu</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(formatRupiah(r.price_per_night))}</td>
                                                <td class="whitespace-nowrap px-3 py-2 font-medium text-emerald-800">${escapeHtml(formatRupiah(r.total_for_stay))}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    }
                    if (Array.isArray(details.available_rooms) && details.available_rooms.length > 0) {
                        return meta + `
                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">#</th>
                                            <th class="px-3 py-2 font-semibold">Kamar Tersedia</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${details.available_rooms.map((name, idx) => `
                                            <tr>
                                                <td class="w-10 px-3 py-2 text-slate-500">${idx + 1}</td>
                                                <td class="px-3 py-2 text-slate-900">${escapeHtml(name)}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    }
                    return meta;
                }

                if (step.tool === 'get_financial_report') {
                    const period = details.period ?? {};
                    const summary = details.summary ?? {};
                    const rows = [
                        ['Periode', `${period.label ?? '-'} (${period.start_date ?? '-'} s.d. ${period.end_date ?? '-'})`],
                        ['Total booking', `${summary.total_bookings ?? 0}`],
                        ['Dikonfirmasi', `${summary.confirmed_bookings ?? 0}`],
                        ['Sedang menginap', `${summary.checked_in_bookings ?? 0}`],
                        ['Selesai', `${summary.checked_out_bookings ?? 0}`],
                        ['Dibatalkan', `${summary.cancelled_bookings ?? 0}`],
                        ['Pendapatan kotor', formatRupiah(summary.gross_revenue)],
                        ['Nilai booking aktif', formatRupiah(summary.active_booking_value)],
                        ['Nilai dibatalkan', formatRupiah(summary.cancelled_value)],
                        ['Rata-rata per booking', formatRupiah(summary.average_booking_value)],
                    ];
                    let html = renderKvTable(rows);
                    if (Array.isArray(details.by_room) && details.by_room.length > 0) {
                        html += `
                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-100 text-slate-600">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Kamar</th>
                                            <th class="px-3 py-2 font-semibold">Jumlah Booking</th>
                                            <th class="px-3 py-2 font-semibold">Pendapatan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${details.by_room.map((room) => `
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-900">${escapeHtml(room.room_name)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">${escapeHtml(room.bookings)}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-emerald-800">${escapeHtml(formatRupiah(room.revenue))}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    }
                    if (details.note) {
                        html += `<p class="mt-2 text-xs leading-5 text-slate-600">${escapeHtml(details.note)}</p>`;
                    }
                    return html;
                }

                const rows = Object.entries(details).map(([key, value]) => [
                    detailLabels[key] ?? key.replaceAll('_', ' '),
                    formatDetailValue(key, value),
                ]);

                return renderKvTable(rows);
            };

            const renderActiveRun = () => {
                if (!activeRun) {
                    activeRunEl.classList.add('hidden');
                    activeRunEl.innerHTML = '';
                    return;
                }

                const run = activeRun;
                const steps = Array.isArray(run.steps) ? run.steps : [];
                const proposals = Array.isArray(run.proposals) ? run.proposals : [];
                const results = Array.isArray(run.execution_results) ? run.execution_results : [];
                const isPending = run.status === 'pending_approval';

                const stepsHtml = steps.map((step, index) => `
                    <li class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <div class="flex items-start gap-3">
                            ${stepBadge(step.status)}
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-900">${index + 1}. ${escapeHtml(step.label)}</p>
                                    <span class="rounded bg-slate-200/70 px-1.5 py-0.5 font-mono text-[10px] text-slate-600">${escapeHtml(step.tool)}${typeof step.duration_ms === 'number' && step.duration_ms > 0 ? ` · ${step.duration_ms} ms` : ''}</span>
                                </div>
                                <p class="mt-1 text-xs leading-5 text-slate-700">${escapeHtml(step.summary)}</p>
                                ${step.details && Object.keys(step.details).length > 0 ? `
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-[11px] font-medium text-emerald-700 hover:underline">Lihat data yang diperiksa</summary>
                                        <div class="mt-2 space-y-2">${renderStepDetailsTable(step)}</div>
                                    </details>
                                ` : ''}
                            </div>
                        </div>
                    </li>
                `).join('');

                const proposalsHtml = proposals.length === 0
                    ? '<p class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">Tidak ada tindakan khusus yang diusulkan untuk perintah ini.</p>'
                    : proposals.map((prop) => {
                        const result = results.find((r) => r.proposal_id === prop.id);
                        return `
                            <div class="rounded-xl border ${prop.action_type === 'confirm_disaster_mode' ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white'} p-4">
                                <div class="flex items-start gap-3">
                                    ${isPending ? `<input type="checkbox" value="${escapeHtml(prop.id)}" checked class="proposal-checkbox mt-1 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">` : ''}
                                    <div class="min-w-0 flex-1 space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-900">${escapeHtml(actionLabels[prop.action_type] ?? prop.action_type)}</span>
                                            ${priorityBadge(prop.priority)}
                                            ${prop.booking_code ? `<span class="font-mono text-xs font-semibold text-slate-700">${escapeHtml(prop.booking_code)}</span>` : ''}
                                        </div>

                                        ${prop.guest_name ? `
                                            <p class="text-sm font-semibold text-slate-900">
                                                ${escapeHtml(prop.guest_name)}
                                                <span class="font-normal text-slate-500">· ${escapeHtml(prop.room_name)} · ${escapeHtml(prop.check_in)} s.d. ${escapeHtml(prop.check_out)}</span>
                                            </p>
                                        ` : ''}

                                        <p class="text-xs leading-5 text-slate-700">${escapeHtml(prop.reason)}</p>

                                        ${(prop.suggested_check_in || prop.suggested_room_name) ? `
                                            <p class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs text-emerald-900">
                                                Usulan alternatif:
                                                ${prop.suggested_room_name ? `<strong>${escapeHtml(prop.suggested_room_name)}</strong>` : ''}
                                                ${prop.suggested_check_in ? `${escapeHtml(prop.suggested_check_in)} s.d. ${escapeHtml(prop.suggested_check_out ?? '')}` : ''}
                                            </p>
                                        ` : ''}

                                        ${prop.whatsapp_message ? `
                                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                <p class="text-[11px] font-semibold text-slate-600">Draf pesan WhatsApp:</p>
                                                <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-800">${escapeHtml(prop.whatsapp_message)}</p>
                                            </div>
                                        ` : ''}

                                        ${result ? `
                                            <div class="rounded-lg border ${result.status === 'executed' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : (result.status === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-slate-200 bg-slate-100 text-slate-700')} p-3 text-xs">
                                                <p class="font-medium">${escapeHtml(result.message)}</p>
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    ${result.whatsapp_url ? `<a href="${escapeHtml(result.whatsapp_url)}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Buka WhatsApp</a>` : ''}
                                                    ${result.booking_url ? `<a href="${escapeHtml(result.booking_url)}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Detail booking</a>` : ''}
                                                    ${result.invoice_url ? `<a href="${escapeHtml(result.invoice_url)}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Invoice</a>` : ''}
                                                    ${result.action_url ? `<button type="button" data-copy="${escapeHtml(result.action_url)}" class="copy-btn rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-800 hover:bg-blue-100">Salin link tamu</button>` : ''}
                                                </div>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');

                activeRunEl.classList.remove('hidden');
                activeRunEl.innerHTML = `
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Hasil Agen AI</p>
                                <h3 class="mt-1 text-base font-bold text-slate-900">"${escapeHtml(run.command)}"</h3>
                                <p class="mt-1 text-sm text-slate-600">${escapeHtml(run.summary)}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                ${runStatusBadge(run.status)}
                                <p class="mt-1 text-[11px] text-slate-400">${escapeHtml(formatDateTime(run.created_at))}</p>
                            </div>
                        </div>

                        <div>
                            <h4 class="mb-3 text-sm font-semibold text-slate-900">Langkah yang dijalankan agen (${steps.length})</h4>
                            <ol class="space-y-2.5">${stepsHtml}</ol>
                        </div>

                        <div>
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-sm font-semibold text-slate-900">Usulan tindakan (${proposals.length})</h4>
                                ${isPending && proposals.length > 0 ? '<span class="text-xs text-slate-500">Centang usulan yang ingin disetujui.</span>' : ''}
                            </div>
                            <div class="space-y-3">${proposalsHtml}</div>
                        </div>

                        ${isPending ? `
                            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
                                <button id="agent-reject-btn" type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    Tolak usulan
                                </button>
                                <button id="agent-approve-btn" type="button" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 disabled:opacity-60">
                                    Setujui &amp; jalankan usulan
                                </button>
                            </div>
                        ` : ''}
                    </div>
                `;

                activeRunEl.querySelectorAll('.copy-btn').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        await navigator.clipboard.writeText(btn.dataset.copy ?? '');
                        const original = btn.textContent;
                        btn.textContent = 'Tersalin!';
                        setTimeout(() => { btn.textContent = original; }, 1500);
                    });
                });

                const approveBtn = document.getElementById('agent-approve-btn');
                if (approveBtn) {
                    approveBtn.addEventListener('click', async () => {
                        clearError();
                        const selectedIds = Array.from(activeRunEl.querySelectorAll('.proposal-checkbox:checked'))
                            .map((el) => el.value);

                        if (proposals.length > 0 && selectedIds.length === 0) {
                            showError('Pilih minimal satu usulan untuk disetujui, atau klik Tolak usulan.');
                            return;
                        }

                        approveBtn.disabled = true;
                        approveBtn.textContent = 'Menjalankan…';

                        try {
                            const url = config.approveUrlTemplate.replace('__RUN_ID__', encodeURIComponent(run.id));
                            const response = await fetch(url, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({ proposal_ids: selectedIds }),
                            });

                            const data = await response.json();
                            if (!response.ok) {
                                throw new Error(data.message ?? 'Gagal menyetujui usulan.');
                            }

                            upsertRun(data.run);
                            if (selectedIds.some((id) => proposals.find((p) => p.id === id)?.action_type === 'confirm_disaster_mode')) {
                                window.location.reload();
                            }
                        } catch (err) {
                            showError(err.message);
                            approveBtn.disabled = false;
                            approveBtn.textContent = 'Setujui & jalankan usulan';
                        }
                    });
                }

                const rejectBtn = document.getElementById('agent-reject-btn');
                if (rejectBtn) {
                    rejectBtn.addEventListener('click', async () => {
                        clearError();
                        rejectBtn.disabled = true;

                        try {
                            const url = config.rejectUrlTemplate.replace('__RUN_ID__', encodeURIComponent(run.id));
                            const response = await fetch(url, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                            });

                            const data = await response.json();
                            if (!response.ok) {
                                throw new Error(data.message ?? 'Gagal menolak usulan.');
                            }

                            upsertRun(data.run);
                        } catch (err) {
                            showError(err.message);
                            rejectBtn.disabled = false;
                        }
                    });
                }
            };

            document.querySelectorAll('.prompt-chip').forEach((chip) => {
                chip.addEventListener('click', () => {
                    commandInput.value = chip.dataset.prompt ?? '';
                    commandInput.focus();
                });
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearError();

                const command = commandInput.value.trim();
                if (command.length < 5) {
                    showError('Perintah minimal 5 karakter.');
                    return;
                }

                setLoading(true);
                try {
                    const response = await fetch(config.commandUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ command }),
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.message ?? 'Agen AI gagal menyusun rencana.');
                    }

                    upsertRun(data);
                    commandInput.value = '';
                } catch (err) {
                    showError(err.message);
                } finally {
                    setLoading(false);
                }
            });

            renderHistory();
            renderActiveRun();
        })();
    </script>
@endsection
