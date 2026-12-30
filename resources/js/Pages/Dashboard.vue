<template>
<AppLayout>

        <DashboardHeader />

        <!-- HERO -->
        <section class="hero">
            <div class="hero-text">
                <h1>Selamat Datang di <span>RanahStay</span></h1>
                <h3>Kelola homestay lebih cerdas dengan bantuan AI.</h3>
                <p>
                    Antisipasi cuaca dan gangguan perjalanan,
                    jaga kenyamanan tamu.
                </p>
            </div>

            <img :src="'/images/rumahgadang.jpg'" alt="Rumah Gadang Sumatera Barat">
        </section>

        <!-- STATISTICS -->
        <section class="stats">

            <div
                v-for="statistic in statistics"
                :key="statistic.label"
            >
                <StatisticCard
                    :title="statistic.label"
                    :value="statistic.value"
                    :description="statistic.description"
                    :icon="statistic.icon"
                    :color="statistic.color"
                />
            </div>

        </section>

        <!-- CONTENT GRID -->
        <section class="content-grid">

            <!-- RISK MAP -->
            <div class="panel map-panel">
                <h3>📍 Peta Risiko Perjalanan – {{ location }}</h3>

                <div class="map-image">
                    <MiniLocationMap
                        :latitude="riskData.property_latitude"
                        :longitude="riskData.property_longitude"
                        :location="location"
                        :risk-level="risk.level"
                    />

                    <div class="map-label">
                        <strong>Risiko {{ risk.level }}</strong>
                        <span>{{ risk.score ?? '—' }}/100 · {{ location }}</span>
                    </div>
                </div>
            </div>

            <!-- AI INTELLIGENCE -->
            <div class="panel ai-panel">
                <h3>🧭 AI Risk Intelligence</h3>

                <div class="ai-status">
                    <div class="robot">🤖</div>
                    <div>
                        <h4>{{ risk.level }} · {{ risk.score ?? '—' }}/100</h4>
                        <p>{{ risk.description }}</p>
                    </div>
                </div>

                <div v-if="primaryRecommendation" class="recommendation">
                    <h4>{{ primaryRecommendation.title }}</h4>
                    <p>{{ primaryRecommendation.description }}</p>
                    <small>{{ primaryRecommendation.category }} · Prioritas {{ primaryRecommendation.priority }}</small>
                </div>
                <div v-else class="recommendation">
                    <h4>Belum ada rekomendasi</h4>
                    <p>Rekomendasi akan tampil setelah data cuaca dan peringatan tersedia.</p>
                </div>

                <a class="ai-risk-link" :href="routes.aiRiskCenter">Lihat AI Risk Center →</a>
                <small class="ai-risk-disclaimer">Data real dari Open-Meteo dan BMKG sesuai lokasi penginapan.</small>
            </div>

            <!-- WEATHER -->
            <div class="panel weather-panel">
                <h3>Cuaca {{ location }}</h3>
                <div class="weather">
                    <div>
                        <h1>{{ formatTemperature(weather.temperature) }}°C</h1>
                        <p>{{ weather.condition ?? 'Data cuaca tidak tersedia' }}</p>
                    </div>
                    <span class="weather-icon">{{ weather.icon ?? '❔' }}</span>
                </div>
                <div class="weather-details">
                    <div>
                        <span>Kelembapan</span>
                        <strong>{{ weather.humidity ?? '—' }}%</strong>
                    </div>
                    <div>
                        <span>Kecepatan angin</span>
                        <strong>{{ formattedWind }}</strong>
                    </div>
                </div>
                <small>Sumber: Open-Meteo · Diperbarui {{ formattedUpdatedAt }}</small>
            </div>

            <!-- WARNING -->
            <div class="panel warning-panel">
                <h3>⚠ {{ warning.title }}</h3>
                <p>{{ warning.message }}</p>
                <small>Tingkat risiko {{ risk.level }} · {{ location }}</small>
            </div>

        </section>

        <!-- BOTTOM GRID -->
        <section class="bottom-grid">

            <BookingChart :chart-data="chartData" />

            <BookingTable :bookings="bookings" />

        </section>

        <footer>
            © {{ year }} RanahStay · Sistem Manajemen Penginapan
        </footer>

</AppLayout>
</template>

<script setup>
import AppLayout from '../Layouts/AppLayout.vue'
import BookingChart from '../Components/BookingChart.vue'
import BookingTable from '../Components/BookingTable.vue'
import DashboardHeader from '../Components/DashboardHeader.vue'
import MiniLocationMap from '../Components/MiniLocationMap.vue'
import StatisticCard from '../Components/StatisticCard.vue'
import routes from '../routes.js'
import { computed } from 'vue'

const props = defineProps({
    statistics: {
        type: Array,
        required: true,
    },
    chartData: {
        type: Array,
        required: true,
    },
    bookings: {
        type: Array,
        required: true,
    },
    year: {
        type: Number,
        required: true,
    },
    riskData: {
        type: Object,
        required: true,
    },
})

const risk = computed(() => props.riskData.risk ?? {})
const weather = computed(() => props.riskData.weather ?? {})
const warning = computed(() => props.riskData.warning ?? {
    title: 'Status pemantauan',
    message: 'Informasi pemantauan belum tersedia.',
})
const location = computed(() => props.riskData.location ?? '-')
const primaryRecommendation = computed(() => props.riskData.recommendations?.[0] ?? null)

const formattedWind = computed(() => {
    if (weather.value.wind_speed === null || weather.value.wind_speed === undefined) {
        return '—'
    }

    return `${Number(weather.value.wind_speed).toLocaleString('id-ID', { maximumFractionDigits: 1 })} km/jam`
})

const formattedUpdatedAt = computed(() => formatTime(weather.value.updated_at ?? risk.value.last_updated))

function formatTemperature(value) {
    if (value === null || value === undefined) {
        return '—'
    }

    return Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 })
}

function formatTime(value) {
    if (!value) {
        return '—'
    }

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) {
        return value
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date)
}

</script>

<style scoped>
* {
    box-sizing: border-box;
}

/* HERO */

.hero {
    min-height: 190px;
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    display: flex;
    align-items: center;
    padding: 30px;
    background: #eef4f0;
    margin-bottom: 20px;
}

.hero-text {
    position: relative;
    z-index: 2;
    max-width: 58%;
}

.hero h1 {
    font-size: 30px;
    margin: 0 0 12px;
}

.hero h1 span {
    color: #587a6b;
}

.hero h3 {
    font-size: 16px;
}

.hero p {
    font-size: 14px;
}

.hero img {
    position: absolute;
    right: 0;
    top: 0;
    width: 48%;
    height: 100%;
    object-fit: cover;
    mask-image: linear-gradient(to right, transparent, black 35%);
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 15px;
    margin-bottom: 20px;
}

/* PANELS */

.content-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr 0.8fr;
    gap: 15px;
    margin-bottom: 20px;
    align-items: stretch;
}

.panel {
    background: white;
    border-radius: 15px;
    padding: 20px;
    border: 1px solid #e8efeb;
    box-shadow: 0 3px 12px #00000008;
    min-width: 0;
}

.panel h3 {
    font-size: 16px;
    margin-top: 0;
}

/* MAP */

.map-panel {
    grid-row: span 2;
}

.map-image {
    height: 280px;
    position: relative;
    overflow: hidden;
    border-radius: 12px;
    background: #e4ede8;
}

.map-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.map-label {
    position: absolute;
    top: 25px;
    left: 20px;
    background: white;
    padding: 12px;
    border-radius: 10px;
    font-size: 13px;
    box-shadow: 0 3px 10px #0002;
}

.map-label strong,
.map-label span {
    display: block;
}

.map-label span {
    margin-top: 4px;
    color: #475569;
    font-size: 11px;
}

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 15px;
    font-size: 11px;
}

/* AI */

.ai-panel {
    background: #f2f7f4;
}

.ai-status {
    display: flex;
    gap: 15px;
    align-items: center;
    margin: 20px 0;
}

.robot {
    font-size: 45px;
    color: #6b9484;
}

.ai-status h4 {
    margin: 0 0 8px;
}

.ai-status p,
.recommendation p {
    font-size: 12px;
    line-height: 1.6;
}

.recommendation {
    background: white;
    border-radius: 12px;
    padding: 15px;
}

.recommendation small {
    display: block;
    margin-top: 8px;
    color: #587a6b;
}

.ai-risk-link {
    display: inline-block;
    margin-top: 14px;
    color: #587a6b;
    font-size: 12px;
    font-weight: 600;
}

.ai-risk-disclaimer {
    display: block;
    margin-top: 6px;
    color: #64748b;
    font-size: 10px;
}

.ai-panel button {
    width: 100%;
    padding: 13px;
    margin-top: 15px;
    background: #587a6b;
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
}

/* WEATHER */

.weather-panel {
    background: #48655a;
    color: white;
}

.weather {
    display: flex;
    align-items: center;
    gap: 20px;
}

.weather-icon {
    font-size: 45px;
}

.weather h1 {
    font-size: 32px;
    margin-bottom: 5px;
}

.weather-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin: 14px 0;
}

.weather-details div {
    display: grid;
    gap: 4px;
    border-radius: 8px;
    background: #ffffff1a;
    padding: 9px;
    font-size: 11px;
}

.weather-details span {
    color: #cbd5d1;
}

.weather-panel small {
    display: block;
    color: #cbd5d1;
}

.warning-panel {
    background: #fff7e8;
    border-color: #f5d99d;
}

.warning-panel p {
    font-size: 13px;
    line-height: 1.6;
}

.warning-panel small {
    display: block;
    margin-top: 8px;
    color: #92400e;
    font-size: 11px;
}

/* BOTTOM */

.bottom-grid {
    display: grid;
    grid-template-columns: 0.8fr 1.2fr;
    gap: 15px;
}

.empty-state {
    color: #64748b;
    text-align: center;
}

.bar-wrapper small {
    font-size: 11px;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

th, td {
    padding: 13px 8px;
    text-align: left;
    border-bottom: 1px solid #edf0ed;
}

th {
    color: #64748b;
}

.safe, .danger, .pending {
    padding: 6px 9px;
    border-radius: 20px;
    white-space: nowrap;
}

.safe {
    background: #e6f2ec;
    color: #4f7767;
}

.danger {
    background: #fee2e2;
    color: #dc2626;
}

.pending {
    background: #dbeafe;
    color: #1d4ed8;
}

footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    font-size: 12px;
}

@media(max-width:1100px) {
    .content-grid {
        grid-template-columns: 1fr 1fr;
    }

    .map-panel {
        grid-row: auto;
    }
}
</style>
