
<script setup>
import { computed } from 'vue';

const props = defineProps({
    riskScore: {
        type: Number,
        default: null,
    },
    riskLevel: {
        type: String,
        required: true,
    },
    alertCount: {
        type: Number,
        default: 0,
    },
    sourceAvailable: {
        type: Boolean,
        default: false,
    },
    location: {
        type: String,
        default: 'Padang, Sumatera Barat',
    },
    description: {
        type: String,
        default: 'Terdapat potensi risiko yang perlu mendapatkan perhatian dan pemantauan lebih lanjut.',
    },
    lastUpdated: {
        type: String,
        default: 'Baru saja',
    },
});

const score = computed(() => {
    if (props.riskScore === null) {
        return null;
    }

    return Math.min(100, Math.max(0, props.riskScore));
});

const riskColor = computed(() => {
    if (!props.sourceAvailable) return '#CBD5E1';
    if (props.alertCount > 0) return '#FBBF24';
    if (props.riskLevel === 'Tinggi') return '#F87171';
    if (props.riskLevel === 'Rendah') return '#4ADE80';
    return '#FBBF24';
});

const riskStatus = computed(() => {
    if (!props.sourceAvailable) return 'Status peringatan BMKG tidak tersedia';
    if (props.alertCount > 0) return `${props.alertCount} peringatan BMKG aktif`;
    return 'Tidak ada peringatan BMKG aktif';
});
</script>

<template>
    <section class="relative h-full overflow-hidden rounded-2xl bg-gradient-to-br from-[#004D43] via-[#006451] to-[#003D36] p-6 text-white shadow-lg">

        <!-- Dekorasi Background -->
        <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/5"></div>
        <div class="absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-emerald-300/5"></div>

        <div class="relative z-10">

            <!-- Header -->
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emerald-200">
                        RanahStay AI System
                    </p>

                    <h2 class="mt-3 text-xl font-bold">
                        AI Risk Intelligence
                    </h2>

                    <p class="mt-2 text-sm text-emerald-100">
                        📍 {{ location }}
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-2xl">
                    🤖
                </div>
            </div>

            <!-- Risk Status -->
            <div class="mt-9 flex flex-col gap-6 sm:flex-row sm:items-center">

                <div
                    v-if="score !== null"
                    class="relative flex h-40 w-40 shrink-0 items-center justify-center rounded-full"
                    :style="{
                        background: `conic-gradient(${riskColor} ${score}%, rgba(255,255,255,0.15) ${score}% 100%)`
                    }"
                >
                    <div class="flex h-32 w-32 flex-col items-center justify-center rounded-full bg-[#06483F]">
                        <span class="text-4xl font-extrabold">
                            {{ score }}
                        </span>

                        <span class="mt-1 text-xs text-emerald-100">
                            Risk Score
                        </span>
                    </div>
                </div>

                <div
                    v-else
                    class="flex h-40 w-40 shrink-0 flex-col items-center justify-center rounded-full border-8"
                    :style="{ borderColor: `${riskColor}55` }"
                >
                    <span class="text-4xl font-extrabold">{{ alertCount }}</span>
                    <span class="mt-1 text-xs text-emerald-100">Peringatan BMKG</span>
                </div>

                <div class="flex-1">
                    <p class="text-sm text-emerald-100">
                        Status pemantauan
                    </p>

                    <h3 class="mt-2 text-2xl font-bold" :style="{ color: riskColor }">
                        {{ riskLevel }}
                    </h3>

                    <p class="mt-3 text-sm leading-6 text-emerald-50/90">
                        {{ description }}
                    </p>

                    <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-2 text-xs text-white">
                        <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: riskColor }"></span>
                        {{ riskStatus }}
                    </div>
                </div>
            </div>

            <!-- Numeric Risk Indicator -->
            <div v-if="score !== null" class="mt-9 border-t border-white/15 pt-6">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-emerald-100">
                        Indikator Risiko
                    </span>

                    <span class="font-bold">
                        {{ score }}%
                    </span>
                </div>

                <div class="mt-3 h-3 overflow-hidden rounded-full bg-white/15">
                    <div
                        class="h-full rounded-full transition-all duration-700"
                        :style="{
                            width: `${score}%`,
                            backgroundColor: riskColor,
                        }"
                    ></div>
                </div>

                <div class="mt-3 flex justify-between text-xs text-emerald-100/80">
                    <span>0% - Aman</span>
                    <span>100% - Tinggi</span>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-4">
                <span class="text-xs text-emerald-100/80">
                    Sinyal peringatan dini BMKG
                </span>

                <span class="text-xs text-emerald-100/80">
                    Diperbarui: {{ lastUpdated }}
                </span>
            </div>

        </div>
    </section>
</template>
