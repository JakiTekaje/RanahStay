<script setup>
import { computed, ref } from 'vue';

import AppLayout from '../Layouts/AppLayout.vue';
import routes from '../routes.js';
import AIRiskIntelligence from '../Components/AIRiskIntelligence.vue';
import AIRecommendation from '../Components/AIRecommendation.vue';
import WeatherCard from '../Components/WeatherCard.vue';
import WarningAlert from '../Components/WarningAlert.vue';
import QuickAction from '../Components/QuickAction.vue';
import NotificationPanel from '../Components/NotificationPanel.vue';

const props = defineProps({
    riskData: {
        type: Object,
        required: true,
    },
});

const location = computed(() => props.riskData.location ?? '-');
const risk = computed(() => props.riskData.risk ?? {});
const weather = computed(() => props.riskData.weather ?? {});
const warning = computed(() => props.riskData.warning ?? {});
const recommendations = computed(() => props.riskData.recommendations ?? []);

const notifications = ref(
    (props.riskData.notifications ?? []).map((notification) => ({ ...notification }))
);

const lastUpdated = computed(() => formatTime(risk.value.last_updated ?? props.riskData.checked_at));

const weatherUpdatedAt = computed(() => formatTime(weather.value.updated_at ?? risk.value.last_updated ?? props.riskData.checked_at));

const windSpeed = computed(() => {
    if (weather.value.wind_speed === null || weather.value.wind_speed === undefined) {
        return '';
    }

    return `${Number(weather.value.wind_speed).toLocaleString('id-ID', { maximumFractionDigits: 1 })} km/jam`;
});

function formatTime(value) {
    if (!value) {
        return '-';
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

// Data akses cepat
const actions = ref([
    {
        id: 1,
        title: 'Peta Risiko',
        description: 'Lihat pemetaan lokasi dan tingkat risiko.',
        icon: '🗺️',
        color: 'bg-emerald-50 text-emerald-700',
    },
    {
        id: 2,
        title: 'Informasi Cuaca',
        description: 'Lihat informasi kondisi cuaca.',
        icon: '🌤️',
        color: 'bg-amber-50 text-amber-700',
    },
    {
        id: 3,
        title: 'Analisis AI',
        description: 'Lihat hasil analisis kecerdasan buatan.',
        icon: '🤖',
        color: 'bg-teal-50 text-teal-700',
    },
    {
        id: 4,
        title: 'Peringatan',
        description: 'Periksa informasi peringatan lingkungan.',
        icon: '🚨',
        color: 'bg-red-50 text-red-700',
    },
]);

// Fungsi tombol akses cepat
function handleAction(action) {
    if (action.id === 1) {
        window.location.href = routes.riskMap;
        return;
    }

    const sectionIds = {
        2: 'weather-section',
        3: 'ai-section',
        4: 'warning-section',
    };

    const target = document.getElementById(sectionIds[action.id]);

    if (target) {
        target.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        });
    }
}

// Fungsi ketika notifikasi diklik
function handleNotification(notification) {
    const selected = notifications.value.find(
        item => item.id === notification.id
    );

    if (selected) {
        selected.unread = false;
    }
}

const currentYear = new Date().getFullYear();
</script>

<template>
    <AppLayout>
        <main class="min-h-screen bg-[#f7f9f8] px-4 py-6 sm:px-6 lg:px-8">

            <div class="mx-auto max-w-7xl">

                <!-- Page Header -->
                <header class="mb-8">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">
                                RanahStay Intelligence System
                            </p>

                            <h1 class="mt-2 text-2xl font-extrabold text-[#45685c] sm:text-3xl">
                                AI Risk Center
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                Pusat informasi dan pemantauan risiko lingkungan penginapan.
                            </p>
                        </div>

                        <div class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white px-4 py-3 shadow-sm">
                            <span class="text-lg">📍</span>

                            <div>
                                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">
                                    Lokasi Pemantauan
                                </p>

                                <p class="text-sm font-bold text-slate-700">
                                    {{ location }}
                                </p>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Main Risk Intelligence -->
                <section id="ai-section" class="mb-6">
                    <AIRiskIntelligence
                        :risk-score="risk.score"
                        :risk-level="risk.level ?? '-'"
                        :alert-count="risk.alert_count ?? 0"
                        :source-available="Boolean(risk.source_available)"
                        :location="location"
                        :description="risk.description"
                        :last-updated="lastUpdated"
                    />
                </section>

                <!-- Warning Alert -->
                <section id="warning-section" class="mb-6">
                    <WarningAlert
                        :title="warning.title"
                        :message="warning.message"
                        :level="warning.level"
                    />
                </section>

                <!-- Weather and Recommendation -->
                <section class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

                    <div id="weather-section">
                        <WeatherCard
                            :location="location"
                            :temperature="weather.temperature"
                            :humidity="weather.humidity"
                            :condition="weather.condition ?? ''"
                            :wind-speed="windSpeed"
                            :updated-at="weatherUpdatedAt"
                        />
                    </div>

                    <div>
                        <AIRecommendation
                            :recommendations="recommendations"
                        />
                    </div>

                </section>

                <!-- Quick Action -->
                <section class="mb-6">
                    <QuickAction
                        :actions="actions"
                        @action="handleAction"
                    />
                </section>

                <!-- Notifications -->
                <section class="mb-6">
                    <NotificationPanel
                        :notifications="notifications"
                        @select-notification="handleNotification"
                    />
                </section>

                <!-- Footer -->
                <footer class="border-t border-emerald-100 py-6 text-center">
                    <p class="text-xs text-slate-400">
                        © {{ currentYear }} RanahStay — Sistem Informasi Pemantauan Risiko.
                    </p>

                    <p class="mt-1 text-[11px] text-slate-400">
                        Data cuaca real dari Open-Meteo dan peringatan dini BMKG mengikuti lokasi penginapan di Pengaturan.
                    </p>
                </footer>

            </div>
        </main>
    </AppLayout>
</template>
