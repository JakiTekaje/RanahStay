
<script setup>
import { computed } from 'vue';

const props = defineProps({
    location: {
        type: String,
        default: 'Padang, Sumatera Barat',
    },
    temperature: {
        type: Number,
        default: 28,
    },
    humidity: {
        type: Number,
        default: 80,
    },
    condition: {
        type: String,
        default: 'Berawan',
    },
    windSpeed: {
        type: String,
        default: '12 km/jam',
    },
    updatedAt: {
        type: String,
        default: 'Baru saja',
    },
});

const weatherIcon = computed(() => {
    const condition = props.condition.toLowerCase();

    if (condition.includes('hujan')) return '🌧️';
    if (condition.includes('cerah')) return '☀️';
    if (condition.includes('berawan')) return '⛅';
    if (condition.includes('badai')) return '⛈️';

    return '🌤️';
});

const weatherDescription = computed(() => {
    const condition = props.condition.toLowerCase();

    if (condition.includes('hujan')) {
        return 'Perhatikan kondisi perjalanan saat hujan.';
    }

    if (condition.includes('cerah')) {
        return 'Cuaca cerah, tetap perhatikan kondisi lingkungan.';
    }

    if (condition.includes('berawan')) {
        return 'Langit berawan, pantau perubahan cuaca.';
    }

    return 'Pantau kondisi cuaca sebelum bepergian.';
});
</script>

<template>
    <section class="h-full overflow-hidden rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">
                    Weather Monitoring
                </p>

                <h2 class="mt-2 text-xl font-bold text-slate-800">
                    Kondisi Cuaca
                </h2>
            </div>

            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                🌤️
            </div>
        </div>

        <!-- Location -->
        <div class="mt-5 flex items-center gap-2 text-sm text-slate-500">
            <span class="text-emerald-600">📍</span>
            {{ location }}
        </div>

        <!-- Main Weather -->
        <div class="mt-6 flex items-center justify-between rounded-2xl bg-gradient-to-br from-[#E8F6EF] to-[#F5FBF7] p-5">
            <div>
                <p class="text-sm font-medium text-emerald-800">
                    Suhu saat ini
                </p>

                <div class="mt-2 flex items-start">
                    <span class="text-5xl font-extrabold tracking-tight text-[#004D43]">
                        {{ temperature }}
                    </span>

                    <span class="mt-1 text-2xl font-semibold text-emerald-700">
                        °C
                    </span>
                </div>

                <p class="mt-2 text-sm font-semibold text-emerald-800">
                    {{ condition }}
                </p>
            </div>

            <div class="flex flex-col items-center">
                <span class="text-6xl">
                    {{ weatherIcon }}
                </span>

                <span class="mt-2 text-xs font-medium text-emerald-700">
                    {{ condition }}
                </span>
            </div>
        </div>

        <!-- Weather Details -->
        <div class="mt-5 grid grid-cols-2 gap-3">

            <!-- Humidity -->
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-lg">
                        💧
                    </span>

                    <span class="text-xs font-medium text-slate-500">
                        Kelembapan
                    </span>
                </div>

                <p class="mt-3 text-2xl font-bold text-slate-800">
                    {{ humidity }}%
                </p>

                <p class="mt-1 text-[11px] text-slate-400">
                    Kadar kelembapan udara
                </p>
            </div>

            <!-- Wind -->
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-lg">
                        💨
                    </span>

                    <span class="text-xs font-medium text-slate-500">
                        Kecepatan Angin
                    </span>
                </div>

                <p class="mt-3 text-2xl font-bold text-slate-800">
                    {{ windSpeed }}
                </p>

                <p class="mt-1 text-[11px] text-slate-400">
                    Kecepatan angin
                </p>
            </div>

        </div>

        <!-- Weather Insight -->
        <div class="mt-5 flex gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-4">
            <span class="text-xl">💡</span>

            <div>
                <p class="text-sm font-bold text-emerald-900">
                    Informasi Cuaca
                </p>

                <p class="mt-1 text-xs leading-5 text-emerald-800">
                    {{ weatherDescription }}
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
            <span class="text-xs text-slate-400">
                Data cuaca simulasi
            </span>

            <span class="text-xs text-emerald-700">
                {{ updatedAt }}
            </span>
        </div>

    </section>
</template>
