
<script setup>
import { ref, computed } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import RiskMap from '../Components/RiskMap.vue';

// ========================================
// DATA WILAYAH SUMATERA BARAT
// ========================================

const locations = ref([
    {
        id: 1,
        name: 'Kabupaten Pesisir Selatan',
        capital: 'Painan',
        category: 'Kabupaten',
        riskLevel: 'Tinggi',
        riskScore: 82,
        description: 'Wilayah pesisir yang perlu memperhatikan perubahan cuaca, curah hujan, dan kondisi gelombang.',
        lat: -1.35,
        lng: 100.57,
    },
    {
        id: 2,
        name: 'Kabupaten Solok',
        capital: 'Arosuka',
        category: 'Kabupaten',
        riskLevel: 'Sedang',
        riskScore: 58,
        description: 'Wilayah dataran tinggi yang perlu memperhatikan potensi hujan dan perubahan kondisi cuaca.',
        lat: -0.92,
        lng: 100.62,
    },
    {
        id: 3,
        name: 'Kabupaten Sijunjung',
        capital: 'Muaro Sijunjung',
        category: 'Kabupaten',
        riskLevel: 'Rendah',
        riskScore: 28,
        description: 'Pemantauan kondisi cuaca dan lingkungan tetap diperlukan.',
        lat: -0.69,
        lng: 100.95,
    },
    {
        id: 4,
        name: 'Kabupaten Tanah Datar',
        capital: 'Batusangkar',
        category: 'Kabupaten',
        riskLevel: 'Sedang',
        riskScore: 61,
        description: 'Wilayah perbukitan yang perlu memperhatikan potensi hujan dan kondisi lingkungan.',
        lat: -0.46,
        lng: 100.58,
    },
    {
        id: 5,
        name: 'Kabupaten Padang Pariaman',
        capital: 'Parit Malintang',
        category: 'Kabupaten',
        riskLevel: 'Tinggi',
        riskScore: 76,
        description: 'Wilayah yang perlu mewaspadai curah hujan tinggi dan potensi genangan.',
        lat: -0.55,
        lng: 100.28,
    },
    {
        id: 6,
        name: 'Kabupaten Agam',
        capital: 'Lubuk Basung',
        category: 'Kabupaten',
        riskLevel: 'Sedang',
        riskScore: 64,
        description: 'Wilayah perbukitan dan sekitar Danau Maninjau yang perlu memperhatikan kondisi cuaca.',
        lat: -0.32,
        lng: 99.99,
    },
    {
        id: 7,
        name: 'Kabupaten Lima Puluh Kota',
        capital: 'Sarilamak',
        category: 'Kabupaten',
        riskLevel: 'Rendah',
        riskScore: 32,
        description: 'Pemantauan cuaca diperlukan terutama pada wilayah perbukitan.',
        lat: -0.10,
        lng: 100.63,
    },
    {
        id: 8,
        name: 'Kabupaten Pasaman',
        capital: 'Lubuk Sikaping',
        category: 'Kabupaten',
        riskLevel: 'Sedang',
        riskScore: 55,
        description: 'Wilayah yang perlu memperhatikan perubahan cuaca dan curah hujan.',
        lat: 0.13,
        lng: 100.17,
    },
    {
        id: 9,
        name: 'Kabupaten Pasaman Barat',
        capital: 'Simpang Empat',
        category: 'Kabupaten',
        riskLevel: 'Tinggi',
        riskScore: 79,
        description: 'Wilayah yang perlu memperhatikan hujan lebat dan potensi bencana hidrometeorologi.',
        lat: 0.08,
        lng: 99.82,
    },
    {
        id: 10,
        name: 'Kabupaten Dharmasraya',
        capital: 'Pulau Punjung',
        category: 'Kabupaten',
        riskLevel: 'Rendah',
        riskScore: 25,
        description: 'Pemantauan kondisi cuaca dan lingkungan secara berkala.',
        lat: -1.10,
        lng: 101.57,
    },
    {
        id: 11,
        name: 'Kabupaten Solok Selatan',
        capital: 'Padang Aro',
        category: 'Kabupaten',
        riskLevel: 'Sedang',
        riskScore: 60,
        description: 'Wilayah perbukitan yang perlu memperhatikan hujan dan kondisi lingkungan.',
        lat: -1.53,
        lng: 101.25,
    },
    {
        id: 12,
        name: 'Kabupaten Kepulauan Mentawai',
        capital: 'Tuapejat',
        category: 'Kabupaten',
        riskLevel: 'Tinggi',
        riskScore: 84,
        description: 'Wilayah kepulauan yang perlu memperhatikan cuaca laut, gelombang, dan hujan.',
        lat: -2.00,
        lng: 99.63,
    },
    {
        id: 13,
        name: 'Kota Padang',
        capital: 'Padang',
        category: 'Kota',
        riskLevel: 'Tinggi',
        riskScore: 85,
        description: 'Wilayah perkotaan dan pesisir yang perlu memperhatikan curah hujan serta potensi banjir.',
        lat: -0.95,
        lng: 100.36,
    },
    {
        id: 14,
        name: 'Kota Solok',
        capital: 'Solok',
        category: 'Kota',
        riskLevel: 'Rendah',
        riskScore: 30,
        description: 'Pemantauan kondisi cuaca dilakukan secara berkala.',
        lat: -0.79,
        lng: 100.65,
    },
    {
        id: 15,
        name: 'Kota Sawahlunto',
        capital: 'Sawahlunto',
        category: 'Kota',
        riskLevel: 'Sedang',
        riskScore: 53,
        description: 'Wilayah perbukitan yang perlu memperhatikan perubahan cuaca.',
        lat: -0.68,
        lng: 100.78,
    },
    {
        id: 16,
        name: 'Kota Padang Panjang',
        capital: 'Padang Panjang',
        category: 'Kota',
        riskLevel: 'Sedang',
        riskScore: 65,
        description: 'Wilayah dataran tinggi yang perlu memperhatikan intensitas hujan.',
        lat: -0.47,
        lng: 100.40,
    },
    {
        id: 17,
        name: 'Kota Bukittinggi',
        capital: 'Bukittinggi',
        category: 'Kota',
        riskLevel: 'Rendah',
        riskScore: 25,
        description: 'Pemantauan kondisi cuaca dan lingkungan secara berkala.',
        lat: -0.30,
        lng: 100.37,
    },
    {
        id: 18,
        name: 'Kota Payakumbuh',
        capital: 'Payakumbuh',
        category: 'Kota',
        riskLevel: 'Rendah',
        riskScore: 29,
        description: 'Pemantauan kondisi cuaca dan lingkungan tetap diperlukan.',
        lat: -0.22,
        lng: 100.63,
    },
    {
        id: 19,
        name: 'Kota Pariaman',
        capital: 'Pariaman',
        category: 'Kota',
        riskLevel: 'Sedang',
        riskScore: 57,
        description: 'Wilayah pesisir yang perlu memperhatikan perubahan cuaca dan kondisi laut.',
        lat: -0.62,
        lng: 100.12,
    },
]);

// ========================================
// FILTER RISIKO
// ========================================

const filters = ['Semua', 'Tinggi', 'Sedang', 'Rendah'];

const selectedFilter = ref('Semua');

const selectedLocation = ref(locations.value[0]);

const filteredLocations = computed(() => {
    if (selectedFilter.value === 'Semua') {
        return locations.value;
    }

    return locations.value.filter((location) => {
        return location.riskLevel === selectedFilter.value;
    });
});

// ========================================
// JUMLAH WILAYAH SETIAP KATEGORI
// ========================================

const riskCounts = computed(() => ({
    Semua: locations.value.length,
    Tinggi: locations.value.filter(
        (item) => item.riskLevel === 'Tinggi'
    ).length,
    Sedang: locations.value.filter(
        (item) => item.riskLevel === 'Sedang'
    ).length,
    Rendah: locations.value.filter(
        (item) => item.riskLevel === 'Rendah'
    ).length,
}));

// ========================================
// PILIH WILAYAH
// ========================================

function selectLocation(location) {
    selectedLocation.value = location;
}
</script>

<template>
    <AppLayout><div class="min-h-screen bg-[#F8FAF8] px-4 py-8 sm:px-6 lg:px-8">

        <div class="mx-auto max-w-7xl space-y-7">

            <!-- HEADER -->
            <header>
                <div class="mb-3 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">
                        RanahStay Risk Intelligence
                    </span>
                </div>

                <h1 class="text-2xl font-extrabold tracking-tight text-[#164B40] sm:text-3xl">
                    Peta Risiko Sumatera Barat
                </h1>

                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                    Pantau kondisi cuaca dan sebaran tingkat risiko di seluruh
                    kabupaten dan kota di Provinsi Sumatera Barat.
                </p>
            </header>

            <!-- STATISTIK -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">

                <div class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">
                        Total Wilayah
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-[#087B59]">
                        {{ riskCounts.Semua }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Kabupaten dan kota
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
                        <h2 class="text-lg font-bold text-[#164B40]">
                            Peta Cuaca dan Risiko
                        </h2>
                        <p class="mt-1 text-xs text-slate-400">
                            Pemantauan kondisi cuaca wilayah Sumatera Barat
                        </p>
                    </div>

                    <span class="rounded-full bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
                        19 Wilayah Terpantau
                    </span>
                </div>

                <RiskMap
                    :locations="locations"
                    @select-location="selectLocation"
                />

            </section>

            <!-- FILTER DAN DETAIL -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                <!-- FILTER -->
                <div class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">

                    <div>
                        <h2 class="text-lg font-bold text-[#164B40]">
                            Filter Tingkat Risiko
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Pilih kategori untuk melihat nama wilayah berdasarkan tingkat risikonya.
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
                                ? 'border-[#087B59] bg-[#087B59] text-white shadow-sm'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:bg-emerald-50'"
                        >
                            {{ filter }}

                            <span class="ml-1">
                                ({{ riskCounts[filter] }})
                            </span>
                        </button>

                    </div>

                    <!-- JUMLAH WILAYAH -->
                    <div class="mt-6 rounded-2xl bg-[#E8F6EF] p-4">

                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-[#164B40]">
                                    Cakupan pemantauan
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Jumlah wilayah sesuai kategori pilihan
                                </p>
                            </div>

                            <p class="text-xl font-extrabold text-[#087B59]">
                                {{ filteredLocations.length }} / 19
                            </p>
                        </div>

                    </div>

                    <!-- DAFTAR NAMA WILAYAH -->
                    <div class="mt-6">

                        <div class="mb-4 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-700">
                                Wilayah Risiko {{ selectedFilter }}
                            </h3>

                            <span class="text-xs font-semibold text-slate-400">
                                {{ filteredLocations.length }} wilayah
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">

                            <button
                                v-for="location in filteredLocations"
                                :key="location.id"
                                @click="selectLocation(location)"
                                class="flex items-center justify-between gap-2 rounded-xl border p-3 text-left transition"
                                :class="selectedLocation?.id === location.id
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
                            Tidak ada wilayah pada kategori ini.
                        </p>

                    </div>

                </div>

                <!-- DETAIL WILAYAH -->
                <aside class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                            Informasi Wilayah
                        </p>

                        <h2 class="mt-2 text-lg font-bold text-[#164B40]">
                            Detail Wilayah
                        </h2>
                    </div>

                    <div v-if="selectedLocation" class="space-y-5">

                        <div>
                            <p class="text-xs text-slate-400">
                                Nama wilayah
                            </p>

                            <h3 class="mt-1 text-base font-bold text-slate-800">
                                {{ selectedLocation.name }}
                            </h3>
                        </div>

                        <div class="grid grid-cols-2 gap-3">

                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs text-slate-400">
                                    Kategori
                                </p>
                                <p class="mt-1 text-sm font-bold text-slate-700">
                                    {{ selectedLocation.category }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs text-slate-400">
                                    Ibu kota
                                </p>
                                <p class="mt-1 text-sm font-bold text-slate-700">
                                    {{ selectedLocation.capital }}
                                </p>
                            </div>

                        </div>

                        <div class="rounded-xl bg-slate-50 p-4">

                            <p class="text-xs text-slate-400">
                                Tingkat risiko
                            </p>

                            <div class="mt-2 flex items-center justify-between">

                                <span
                                    class="rounded-full px-3 py-1.5 text-xs font-bold"
                                    :class="{
                                        'bg-red-100 text-red-700': selectedLocation.riskLevel === 'Tinggi',
                                        'bg-amber-100 text-amber-700': selectedLocation.riskLevel === 'Sedang',
                                        'bg-emerald-100 text-emerald-700': selectedLocation.riskLevel === 'Rendah'
                                    }"
                                >
                                    {{ selectedLocation.riskLevel }}
                                </span>

                                <span class="text-lg font-extrabold text-slate-700">
                                    {{ selectedLocation.riskScore }}/100
                                </span>

                            </div>

                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="{
                                        'bg-red-500': selectedLocation.riskLevel === 'Tinggi',
                                        'bg-amber-500': selectedLocation.riskLevel === 'Sedang',
                                        'bg-emerald-500': selectedLocation.riskLevel === 'Rendah'
                                    }"
                                    :style="{ width: selectedLocation.riskScore + '%' }"
                                ></div>
                            </div>

                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-400">
                                Keterangan
                            </p>

                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                {{ selectedLocation.description }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-amber-100 bg-amber-50 p-3">
                            <p class="text-xs leading-5 text-amber-800">
                                Data tingkat risiko pada halaman ini masih berupa
                                data contoh untuk tampilan aplikasi, bukan hasil
                                penilaian risiko resmi secara real-time.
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
                        Peta menampilkan kondisi cuaca berdasarkan titik pemantauan
                        wilayah. Informasi cuaca dapat berubah sesuai pembaruan
                        sumber data. Kategori risiko yang ditampilkan masih
                        menggunakan data simulasi.
                    </p>
                </div>
            </div>

        </div>

    </div></AppLayout>
</template>
