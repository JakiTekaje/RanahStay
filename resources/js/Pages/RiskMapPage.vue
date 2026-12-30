<script setup>
import { computed, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import RiskMap from '../Components/RiskMap.vue';

const props = defineProps({
    riskMapData: {
        type: Object,
        default: () => ({
            location: '-',
            province: '',
            city: '',
            property_name: '',
            points: [],
            bmkg_alerts: [],
        }),
    },
});

const locations = computed(() => props.riskMapData.points ?? []);

const filters = ['Semua', 'Tinggi', 'Sedang', 'Rendah'];

const selectedFilter = ref('Semua');
const selectedLocation = ref(null);

const activeLocation = computed(() => selectedLocation.value ?? locations.value[0] ?? null);

const filteredLocations = computed(() => {
    if (selectedFilter.value === 'Semua') {
        return locations.value;
    }

    return locations.value.filter((location) => location.riskLevel === selectedFilter.value);
});

const riskCounts = computed(() => ({
    Semua: locations.value.length,
    Tinggi: locations.value.filter((item) => item.riskLevel === 'Tinggi').length,
    Sedang: locations.value.filter((item) => item.riskLevel === 'Sedang').length,
    Rendah: locations.value.filter((item) => item.riskLevel === 'Rendah').length,
}));

function selectLocation(location) {
    selectedLocation.value = location;
}

function formatNumber(value, digits = 1) {
    if (value === null || value === undefined) {
        return '—';
    }

    return Number(value).toLocaleString('id-ID', { maximumFractionDigits: digits });
}

function formatWeatherTime(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}
</script>

<template>
    <AppLayout><div class="min-h-screen bg-[#f7f9f8] px-4 py-8 sm:px-6 lg:px-8">

        <div class="mx-auto max-w-7xl space-y-7">

            <!-- HEADER -->
            <header>
                <div class="mb-3 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">
                        RanahStay Risk Intelligence
                    </span>
                </div>

                <h1 class="text-2xl font-extrabold tracking-tight text-[#46655a] sm:text-3xl">
                    Peta Risiko {{ riskMapData.province || 'Lokasi Penginapan' }}
                </h1>

                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                    Pantau kondisi cuaca real dan tingkat risiko di sekitar {{ riskMapData.location }}:
                    titik penginapan beserta kota-kota terdekat yang mengikuti lokasi di Pengaturan.
                </p>
            </header>

            <!-- STATISTIK -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">

                <div class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">
                        Total Titik
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-[#4f7767]">
                        {{ riskCounts.Semua }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Penginapan dan kota sekitar
                    </p>
                </div>

                <div class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">
                        Risiko Tinggi
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-red-600">
                        {{ riskCounts.Tinggi }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Perlu perhatian
                    </p>
                </div>

                <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">
                        Risiko Sedang
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-600">
                        {{ riskCounts.Sedang }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Perlu pemantauan
                    </p>
                </div>

                <div class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">
                        Risiko Rendah
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600">
                        {{ riskCounts.Rendah }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Kondisi relatif rendah
                    </p>
                </div>

            </section>

            <!-- PETA -->
            <section class="overflow-hidden rounded-3xl border border-slate-100 bg-white p-4 shadow-sm sm:p-6">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-[#46655a]">
                            Peta Cuaca dan Risiko
                        </h2>
                        <p class="mt-1 text-xs text-slate-400">
                            Pemantauan kondisi cuaca real di sekitar {{ riskMapData.location }}
                        </p>
                    </div>

                    <span class="rounded-full bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
                        {{ locations.length }} Titik Terpantau
                    </span>
                </div>

                <RiskMap
                    :locations="locations"
                    :province="riskMapData.province"
                    @select-location="selectLocation"
                />

            </section>

            <!-- FILTER DAN DETAIL -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                <!-- FILTER -->
                <div class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">

                    <div>
                        <h2 class="text-lg font-bold text-[#46655a]">
                            Filter Tingkat Risiko
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Pilih kategori untuk melihat titik pemantauan berdasarkan tingkat risikonya.
                        </p>
                    </div>

                    <!-- TOMBOL FILTER -->
                    <div class="mt-5 flex flex-wrap gap-3">

                        <button
                            v-for="filter in filters"
                            :key="filter"
                            @click="selectedFilter = filter"
                            class="rounded-xl border px-5 py-2.5 text-sm font-bold transition"
                            :class="selectedFilter === filter
                                ? 'border-[#4f7767] bg-[#4f7767] text-white shadow-sm'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:bg-emerald-50'"
                        >
                            {{ filter }}

                            <span class="ml-1">
                                ({{ riskCounts[filter] }})
                            </span>
                        </button>

                    </div>

                    <!-- JUMLAH WILAYAH -->
                    <div class="mt-6 rounded-2xl bg-[#eef5f1] p-4">

                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-[#46655a]">
                                    Cakupan pemantauan
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Jumlah titik sesuai kategori pilihan
                                </p>
                            </div>

                            <p class="text-xl font-extrabold text-[#4f7767]">
                                {{ filteredLocations.length }} / {{ locations.length }}
                            </p>
                        </div>

                    </div>

                    <!-- DAFTAR NAMA WILAYAH -->
                    <div class="mt-6">

                        <div class="mb-4 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-700">
                                Titik Risiko {{ selectedFilter }}
                            </h3>

                            <span class="text-xs font-semibold text-slate-400">
                                {{ filteredLocations.length }} titik
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">

                            <button
                                v-for="location in filteredLocations"
                                :key="location.id"
                                @click="selectLocation(location)"
                                class="flex items-center justify-between gap-2 rounded-xl border p-3 text-left transition"
                                :class="activeLocation?.id === location.id
                                    ? 'border-emerald-400 bg-emerald-50'
                                    : 'border-slate-100 bg-white hover:border-emerald-300 hover:bg-emerald-50'"
                            >

                                <span class="text-xs font-semibold text-slate-700">
                                    {{ location.name }}
                                </span>

                                <span
                                    class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold"
                                    :class="{
                                        'bg-red-100 text-red-700': location.riskLevel === 'Tinggi',
                                        'bg-amber-100 text-amber-700': location.riskLevel === 'Sedang',
                                        'bg-emerald-100 text-emerald-700': location.riskLevel === 'Rendah'
                                    }"
                                >
                                    {{ location.riskLevel }}
                                </span>

                            </button>

                        </div>

                        <p
                            v-if="filteredLocations.length === 0"
                            class="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-400"
                        >
                            Tidak ada titik pada kategori ini.
                        </p>

                    </div>

                </div>

                <!-- DETAIL WILAYAH -->
                <aside class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                            Informasi Wilayah
                        </p>

                        <h2 class="mt-2 text-lg font-bold text-[#46655a]">
                            Detail Wilayah
                        </h2>
                    </div>

                    <div v-if="activeLocation" class="space-y-5">

                        <div>
                            <p class="text-xs text-slate-400">
                                Nama wilayah
                            </p>

                            <h3 class="mt-1 text-base font-bold text-slate-800">
                                {{ activeLocation.name }}
                            </h3>
                        </div>

                        <div class="grid grid-cols-2 gap-3">

                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs text-slate-400">
                                    Kategori
                                </p>
                                <p class="mt-1 text-sm font-bold text-slate-700">
                                    {{ activeLocation.category }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs text-slate-400">
                                    {{ activeLocation.is_property ? 'Kota' : 'Ibu kota' }}
                                </p>
                                <p class="mt-1 text-sm font-bold text-slate-700">
                                    {{ activeLocation.capital }}
                                </p>
                            </div>

                        </div>

                        <div class="rounded-xl bg-slate-50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs text-slate-400">
                                    Kondisi cuaca saat ini
                                </p>
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700">
                                    Open-Meteo
                                </span>
                            </div>

                            <template v-if="activeLocation.weather?.available">
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-slate-700">
                                        {{ activeLocation.weather.icon }} {{ activeLocation.weather.condition }}
                                    </p>
                                    <p class="text-lg font-extrabold text-[#4f7767]">
                                        {{ formatNumber(activeLocation.weather.temperature) }}°C
                                    </p>
                                </div>

                                <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                                    <div class="rounded-lg bg-white p-2">
                                        <p class="text-[10px] text-slate-400">Kelembapan</p>
                                        <p class="mt-0.5 text-xs font-bold text-slate-700">{{ activeLocation.weather.humidity ?? '—' }}%</p>
                                    </div>
                                    <div class="rounded-lg bg-white p-2">
                                        <p class="text-[10px] text-slate-400">Hujan</p>
                                        <p class="mt-0.5 text-xs font-bold text-slate-700">{{ formatNumber(activeLocation.weather.precipitation) }} mm</p>
                                    </div>
                                    <div class="rounded-lg bg-white p-2">
                                        <p class="text-[10px] text-slate-400">Angin</p>
                                        <p class="mt-0.5 text-xs font-bold text-slate-700">{{ formatNumber(activeLocation.weather.wind_speed) }} km/j</p>
                                    </div>
                                </div>

                                <p class="mt-3 text-[11px] text-slate-400">
                                    Diperbarui {{ formatWeatherTime(activeLocation.weather.updated_at) }}
                                </p>
                            </template>
                            <template v-else>
                                <p class="mt-2 text-sm font-semibold text-slate-500">
                                    Data cuaca tidak tersedia
                                </p>
                            </template>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-4">

                            <p class="text-xs text-slate-400">
                                Tingkat risiko
                            </p>

                            <div class="mt-2 flex items-center justify-between">

                                <span
                                    class="rounded-full px-3 py-1.5 text-xs font-bold"
                                    :class="{
                                        'bg-red-100 text-red-700': activeLocation.riskLevel === 'Tinggi',
                                        'bg-amber-100 text-amber-700': activeLocation.riskLevel === 'Sedang',
                                        'bg-emerald-100 text-emerald-700': activeLocation.riskLevel === 'Rendah'
                                    }"
                                >
                                    {{ activeLocation.riskLevel }}
                                </span>

                                <span class="text-lg font-extrabold text-slate-700">
                                    {{ activeLocation.riskScore }}/100
                                </span>

                            </div>

                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="{
                                        'bg-red-500': activeLocation.riskLevel === 'Tinggi',
                                        'bg-amber-500': activeLocation.riskLevel === 'Sedang',
                                        'bg-emerald-500': activeLocation.riskLevel === 'Rendah'
                                    }"
                                    :style="{ width: activeLocation.riskScore + '%' }"
                                ></div>
                            </div>

                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-400">
                                Keterangan
                            </p>

                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                {{ activeLocation.description }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-amber-100 bg-amber-50 p-3">
                            <p class="text-xs leading-5 text-amber-800">
                                Skor risiko dihitung otomatis dari data cuaca real Open-Meteo
                                (kondisi cuaca, curah hujan, angin, kelembapan) dan peringatan
                                aktif BMKG untuk {{ riskMapData.province || 'provinsi penginapan' }}.
                            </p>
                        </div>

                    </div>

                </aside>

            </section>

            <!-- KETERANGAN -->
            <div class="rounded-2xl border border-emerald-100 bg-white p-4">
                <div class="flex items-start gap-3">
                    <span class="text-lg">ⓘ</span>

                    <p class="text-xs leading-6 text-slate-500">
                        Data cuaca diambil langsung dari Open-Meteo dan peringatan dini BMKG
                        mengikuti lokasi penginapan pada halaman Pengaturan. Skor risiko
                        merupakan estimasi otomatis untuk membantu pemantauan, bukan
                        penilaian risiko resmi.
                    </p>
                </div>
            </div>

        </div>

    </div></AppLayout>
</template>
