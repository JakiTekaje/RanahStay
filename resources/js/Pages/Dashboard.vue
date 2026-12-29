<template>
<AppLayout @search="handleSearch">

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
                <h3>📍 Peta Risiko Perjalanan – Sumatera Barat</h3>

                <div class="map-image">
                    <img :src="'/images/peta.png'" alt="Peta Risiko Sumatera Barat">

                    <div class="map-label">
                        Data risiko belum tersedia
                    </div>
                </div>
            </div>

            <!-- AI INTELLIGENCE -->
            <div class="panel ai-panel">
                <h3>✦ AI Risk Intelligence</h3>

                <div class="ai-status">
                    <div class="robot">✦</div>
                    <div>
                        <h4>Analisis Risiko oleh AI</h4>
                        <p>
                            Analisis risiko belum terhubung ke sumber data.
                        </p>
                    </div>
                </div>

                <div class="recommendation">
                    <h4>Informasi</h4>
                    <p>Rekomendasi akan tampil setelah integrasi analisis tersedia.</p>
                </div>
            </div>

            <!-- WEATHER -->
            <div class="panel weather-panel">
                <h3>Cuaca Sumatera Barat</h3>
                <div class="weather">
                    <div>
                        <p>Data cuaca belum terhubung.</p>
                    </div>
                </div>
                <small>Informasi cuaca akan tampil setelah integrasi tersedia.</small>
            </div>

            <!-- WARNING -->
            <div class="panel warning-panel">
                <h3>⚠ Peringatan Hari Ini</h3>
                <p>
                    Belum ada sumber data peringatan cuaca yang terhubung.
                </p>
            </div>

        </section>

        <!-- BOTTOM GRID -->
        <section class="bottom-grid">

            <BookingChart :chart-data="chartData" />

            <BookingTable :bookings="filteredBookings" :search-term="searchQuery" />

        </section>

        <footer>
            © {{ year }} RanahStay · Intelligent Hospitality Management
        </footer>

</AppLayout>
</template>

<script setup>
import AppLayout from '../Layouts/AppLayout.vue'
import BookingChart from '../Components/BookingChart.vue'
import BookingTable from '../Components/BookingTable.vue'
import DashboardHeader from '../Components/DashboardHeader.vue'
import StatisticCard from '../Components/StatisticCard.vue'
import { computed, ref } from 'vue'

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
})

const searchQuery = ref('')

const filteredBookings = computed(() => {
    const searchTerm = searchQuery.value.trim().toLowerCase()

    if (searchTerm === '') {
        return props.bookings
    }

    return props.bookings.filter((booking) => [
        booking.code,
        booking.guestName,
        booking.roomName,
        booking.status,
    ].some((value) => value.toLowerCase().includes(searchTerm)))
})

const handleSearch = (searchTerm) => {
    searchQuery.value = searchTerm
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
    background: #e8f2eb;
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
    color: #047857;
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
    border: 1px solid #e8eeea;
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
    background: #dcece2;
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

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 15px;
    font-size: 11px;
}

/* AI */

.ai-panel {
    background: #ecfdf5;
}

.ai-status {
    display: flex;
    gap: 15px;
    align-items: center;
    margin: 20px 0;
}

.robot {
    font-size: 45px;
    color: #059669;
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

.ai-panel button {
    width: 100%;
    padding: 13px;
    margin-top: 15px;
    background: #047857;
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
}

/* WEATHER */

.weather-panel {
    background: #064e3b;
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

.weather-panel small {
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
    background: #dcfce7;
    color: #15803d;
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
