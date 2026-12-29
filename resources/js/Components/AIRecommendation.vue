<script setup>
import { computed } from 'vue';

const props = defineProps({
    recommendations: {
        type: Array,
        default: () => [
            {
                id: 1,
                title: 'Pantau Kondisi Cuaca',
                description: 'Periksa perkembangan cuaca sebelum melakukan perjalanan.',
                category: 'Cuaca',
                priority: 'Tinggi',
            },
            {
                id: 2,
                title: 'Periksa Jalur Perjalanan',
                description: 'Pastikan jalur perjalanan tidak melewati wilayah rawan bencana.',
                category: 'Perjalanan',
                priority: 'Sedang',
            },
            {
                id: 3,
                title: 'Siapkan Informasi Darurat',
                description: 'Simpan informasi kontak dan layanan darurat setempat.',
                category: 'Keselamatan',
                priority: 'Sedang',
            },
        ],
    },
});

const recommendationIcons = {
    Cuaca: '🌦️',
    Perjalanan: '🗺️',
    Keselamatan: '🛡️',
    Booking: '📅',
    default: '✨',
};

const getIcon = (category) => {
    return recommendationIcons[category] || recommendationIcons.default;
};

const getPriorityClass = (priority) => {
    if (priority === 'Tinggi') {
        return 'bg-red-50 text-red-600 border-red-100';
    }

    if (priority === 'Sedang') {
        return 'bg-amber-50 text-amber-600 border-amber-100';
    }

    return 'bg-emerald-50 text-emerald-700 border-emerald-100';
};

const totalRecommendations = computed(() => {
    return props.recommendations.length;
});
</script>

<template>
    <section class="h-full rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">

        <!-- Header -->
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-lg">
                        ✨
                    </span>

                    <h2 class="text-lg font-bold text-slate-800">
                        AI Recommendation
                    </h2>
                </div>

                <p class="mt-2 text-sm text-slate-500">
                    Rekomendasi cerdas untuk membantu pengelolaan homestay.
                </p>
            </div>

            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                {{ totalRecommendations }} Rekomendasi
            </span>
        </div>

        <!-- AI Information -->
        <div class="mt-5 flex gap-3 rounded-xl bg-emerald-50 p-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-2xl shadow-sm">
                🤖
            </div>

            <div>
                <p class="text-sm font-bold text-emerald-900">
                    Analisis RanahStay AI
                </p>

                <p class="mt-1 text-xs leading-5 text-emerald-800">
                    Berikut rekomendasi tindakan berdasarkan informasi risiko wilayah yang tersedia.
                </p>
            </div>
        </div>

        <!-- Recommendation List -->
        <div class="mt-5 space-y-3">

            <div
                v-for="(item, index) in recommendations"
                :key="item.id ?? index"
                class="rounded-xl border border-slate-100 bg-white p-4 transition duration-200 hover:border-emerald-200 hover:bg-emerald-50/30"
            >
                <div class="flex items-start gap-3">

                    <!-- Icon -->
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                        {{ getIcon(item.category) }}
                    </div>

                    <!-- Content -->
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-800">
                                {{ item.title }}
                            </h3>

                            <span
                                class="rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                :class="getPriorityClass(item.priority)"
                            >
                                {{ item.priority || 'Normal' }}
                            </span>
                        </div>

                        <p class="mt-2 text-xs leading-5 text-slate-500">
                            {{ item.description }}
                        </p>

                        <span class="mt-3 inline-block text-[11px] font-semibold text-emerald-700">
                            {{ item.category || 'Rekomendasi' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="recommendations.length === 0"
                class="rounded-xl border border-dashed border-slate-200 p-8 text-center"
            >
                <span class="text-3xl">✨</span>

                <p class="mt-3 text-sm font-semibold text-slate-700">
                    Belum Ada Rekomendasi
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    Rekomendasi akan ditampilkan ketika data tersedia.
                </p>
            </div>

        </div>

        <!-- Footer -->
        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-center text-xs text-slate-400">
                ✨ Rekomendasi menggunakan data simulasi.
            </p>
        </div>

    </section>
</template>
