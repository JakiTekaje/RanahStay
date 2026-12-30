@extends('management-layout')

@section('title', 'Pengaturan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Pengaturan</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola akun pengguna dan informasi penginapan.</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Profil akun</h2>
            <p class="mt-1 text-sm text-slate-500">Email digunakan untuk masuk ke aplikasi.</p>

            <form method="POST" action="{{ route('settings.account.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan profil</button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Informasi penginapan</h2>
            <p class="mt-1 text-sm text-slate-500">Informasi ini disimpan di database untuk penggunaan aplikasi.</p>

            <form method="POST" action="{{ route('settings.property.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="property_name" class="mb-1 block text-sm font-medium">Nama penginapan</label>
                    <input id="property_name" name="property_name" type="text" value="{{ old('property_name', $propertySettings->property_name) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('property_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="property_city" class="mb-1 block text-sm font-medium">Kota/Kabupaten</label>
                    <input id="property_city" name="property_city" type="text" value="{{ old('property_city', $propertySettings->property_city ?? $resolvedLocation['city']) }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('property_city') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk peta cuaca real, skor risiko, rekomendasi AI, dan notifikasi.</p>
                </div>

                <div>
                    <label for="property_province" class="mb-1 block text-sm font-medium">Provinsi</label>
                    <input id="property_province" name="property_province" type="text" value="{{ old('property_province', $propertySettings->property_province) }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('property_province') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk pencocokan peringatan dini cuaca BMKG tingkat provinsi.</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm font-medium">Lokasi aktif saat ini</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $resolvedLocation['label'] }} · {{ number_format($resolvedLocation['latitude'], 4, '.', '') }}, {{ number_format($resolvedLocation['longitude'], 4, '.', '') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Saat Kota/Kabupaten atau Provinsi diubah, koordinat dihitung otomatis lewat Open-Meteo Geocoding.</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="property_latitude" class="mb-1 block text-sm font-medium">Latitude (opsional)</label>
                            <input id="property_latitude" name="property_latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ old('property_latitude') }}" placeholder="{{ $resolvedLocation['latitude'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @error('property_latitude') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="property_longitude" class="mb-1 block text-sm font-medium">Longitude (opsional)</label>
                            <input id="property_longitude" name="property_longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ old('property_longitude') }}" placeholder="{{ $resolvedLocation['longitude'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @error('property_longitude') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Kosongkan keduanya agar koordinat mengikuti geocoding otomatis dari kota dan provinsi.</p>
                </div>

                <div>
                    <label for="address" class="mb-1 block text-sm font-medium">Alamat</label>
                    <textarea id="address" name="address" rows="3" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('address', $propertySettings->address) }}</textarea>
                    @error('address') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="contact_email" class="mb-1 block text-sm font-medium">Email kontak</label>
                        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $propertySettings->contact_email) }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('contact_email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact_phone" class="mb-1 block text-sm font-medium">Telepon</label>
                        <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $propertySettings->contact_phone) }}" maxlength="30" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('contact_phone') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="policy" class="mb-1 block text-sm font-medium">Kebijakan penginapan</label>
                    <textarea id="policy" name="policy" rows="4" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('policy', $propertySettings->policy) }}</textarea>
                    @error('policy') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="user_cancellation_refund_percent" class="mb-1 block text-sm font-medium">Refund pembatalan pribadi (%)</label>
                        <input id="user_cancellation_refund_percent" name="user_cancellation_refund_percent" type="number" min="0" max="100" value="{{ old('user_cancellation_refund_percent', $propertySettings->user_cancellation_refund_percent) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('user_cancellation_refund_percent') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="disaster_refund_percent" class="mb-1 block text-sm font-medium">Refund bencana alam (%)</label>
                        <input id="disaster_refund_percent" name="disaster_refund_percent" type="number" min="0" max="100" value="{{ old('disaster_refund_percent', $propertySettings->disaster_refund_percent) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('disaster_refund_percent') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="max_reschedule_shift_days" class="mb-1 block text-sm font-medium">Maksimal pergeseran check-in (hari)</label>
                        <input id="max_reschedule_shift_days" name="max_reschedule_shift_days" type="number" min="1" max="365" value="{{ old('max_reschedule_shift_days', $propertySettings->max_reschedule_shift_days) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('max_reschedule_shift_days') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="public_action_link_hours" class="mb-1 block text-sm font-medium">Masa berlaku link pengguna (jam)</label>
                        <input id="public_action_link_hours" name="public_action_link_hours" type="number" min="1" max="720" value="{{ old('public_action_link_hours', $propertySettings->public_action_link_hours) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('public_action_link_hours') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <input type="hidden" name="property_access_reopened" value="0">
                <label class="flex items-start gap-2 text-sm">
                    <input name="property_access_reopened" type="checkbox" value="1" @checked((bool) old('property_access_reopened', $propertySettings->property_access_reopened)) class="mt-1 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    <span>
                        Akses ke penginapan sudah terbuka kembali
                        <span class="mt-1 block text-xs text-slate-500">Perpanjangan reschedule akibat bencana berakhir setelah peringatan BMKG tidak aktif dan admin menandai akses pulih.</span>
                    </span>
                </label>

                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan informasi</button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Status peringatan BMKG</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Feed resmi BMKG ·
                        <a href="https://www.bmkg.go.id/data/cap" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">sumber dan ketentuan data</a>
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $bmkgStatus['status'] === 'available' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $bmkgStatus['status'] === 'available' ? 'Terhubung' : 'Tidak tersedia' }}
                </span>
            </div>

            @if ($bmkgStatus['error'])
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ $bmkgStatus['error'] }}</p>
            @elseif ($bmkgStatus['alerts'] === [])
                <p class="mt-4 text-sm text-slate-600">Tidak ada peringatan cuaca aktif untuk {{ $propertySettings->property_province }} pada pemeriksaan terakhir.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($bmkgStatus['alerts'] as $alert)
                        <li class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                            <p class="font-semibold text-amber-900">{{ $alert['title'] }}</p>
                            <p class="mt-1 text-sm text-amber-800">{{ $alert['description'] }}</p>
                            <p class="mt-2 text-xs text-amber-700">Terbit: {{ $alert['published_at'] }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-5 rounded-xl border p-4 {{ $bmkgStatus['disaster_mode_active'] ? 'border-red-200 bg-red-50' : ($bmkgStatus['requires_operator_confirmation'] ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50') }}">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold {{ $bmkgStatus['disaster_mode_active'] ? 'text-red-900' : ($bmkgStatus['requires_operator_confirmation'] ? 'text-amber-900' : 'text-slate-800') }}">
                            Status mode bencana:
                            @if ($bmkgStatus['disaster_mode_active'])
                                Aktif (dikonfirmasi operator)
                            @elseif ($bmkgStatus['requires_operator_confirmation'])
                                Menunggu konfirmasi operator
                            @else
                                Nonaktif
                            @endif
                        </p>
                        <p class="mt-1 text-xs leading-5 {{ $bmkgStatus['disaster_mode_active'] ? 'text-red-800' : ($bmkgStatus['requires_operator_confirmation'] ? 'text-amber-800' : 'text-slate-600') }}">
                            @if ($bmkgStatus['disaster_mode_active'])
                                Refund bencana ({{ $propertySettings->disaster_refund_percent }}%) dan reschedule diperpanjang sedang terbuka.
                                @if ($bmkgStatus['disaster_mode_confirmed_at'])
                                    Dikonfirmasi {{ \Illuminate\Support\Carbon::parse($bmkgStatus['disaster_mode_confirmed_at'])->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB{{ $bmkgStatus['disaster_mode_confirmed_by_name'] ? ' oleh '.$bmkgStatus['disaster_mode_confirmed_by_name'] : '' }}.
                                @endif
                            @elseif ($bmkgStatus['requires_operator_confirmation'])
                                Peringatan BMKG bersifat tingkat provinsi ({{ $propertySettings->property_province }}) dan tidak otomatis mengaktifkan mode bencana. Pastikan lokasi/akses penginapan benar-benar terdampak sebelum mengaktifkan.
                            @else
                                Refund bencana dan perpanjangan reschedule hanya terbuka setelah ada peringatan BMKG aktif dan konfirmasi manual operator.
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($bmkgStatus['disaster_mode_active'])
                            <form method="POST" action="{{ route('settings.disaster-mode.deactivate') }}" onsubmit="return confirm('Nonaktifkan mode bencana dan kembalikan kebijakan booking normal?');">
                                @csrf
                                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                                    Nonaktifkan mode bencana
                                </button>
                            </form>
                        @elseif ($bmkgStatus['status'] === 'available' && $bmkgStatus['alerts'] !== [])
                            <form method="POST" action="{{ route('settings.disaster-mode.confirm') }}" onsubmit="return confirm('Anda yakin lokasi/akses penginapan terdampak dan ingin membuka refund bencana serta perpanjangan reschedule?');">
                                @csrf
                                <button type="submit" class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">
                                    Konfirmasi & aktifkan mode bencana
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                @error('disaster_mode') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <p class="mt-4 text-xs leading-5 text-slate-500">
                Ini adalah sinyal peringatan dini cuaca BMKG, bukan prediksi AI dan bukan data semua jenis bencana atau kondisi jalan.
                Pemeriksaan berlangsung otomatis setiap 15 menit; aktivasi maupun penonaktifan mode bencana memerlukan konfirmasi operator.
            </p>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm xl:col-span-2">
            <h2 class="text-lg font-semibold">Ubah password</h2>
            <p class="mt-1 text-sm text-slate-500">Masukkan password saat ini. Password baru harus minimal 12 karakter.</p>

            <form method="POST" action="{{ route('settings.password.update') }}" class="mt-5 grid gap-4 sm:grid-cols-3">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium">Password saat ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('current_password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium">Password baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium">Konfirmasi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>

                <div class="sm:col-span-3">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Perbarui password</button>
                </div>
            </form>
        </section>
    </div>
@endsection
