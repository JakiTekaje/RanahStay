<script setup>
import { computed, ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
    province: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['select-location']);

const mapElement = ref(null);

let map = null;
let locationLayer = null;
let radarLayer = null;

function getRiskColor(level) {
    if (level === 'Tinggi') return '#d9827d';
    if (level === 'Sedang') return '#dfb06b';
    return '#6b9484';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function validLocations() {
    return props.locations.filter(location => {
        const lat = Number(location.lat);
        const lng = Number(location.lng);

        return Number.isFinite(lat) && Number.isFinite(lng);
    });
}

const mapStatus = computed(() => {
    const locations = validLocations();

    if (locations.length === 0) {
        return 'Tidak ada titik pemantauan yang valid';
    }

    const available = locations.filter(location => location.weather?.available).length;

    if (available === 0) {
        return 'Data cuaca tidak tersedia';
    }

    if (available < locations.length) {
        return `Data cuaca tersedia untuk ${available} dari ${locations.length} titik`;
    }

    return `Pemantauan cuaca real${props.province ? ` · ${props.province}` : ''}`;
});

function popupContent(location) {
    const weather = location.weather;
    const isAvailable = Boolean(weather?.available);
    const riskLevel = escapeHtml(location.riskLevel);
    const riskScore = location.riskScore ?? '—';

    const weatherSection = isAvailable
        ? `
            <div style="margin-top:12px;padding:12px;background:#f3f8f5;border-radius:12px;">
                <div style="font-size:14px;font-weight:700;color:#527567;">
                    ${escapeHtml(weather.icon)} ${escapeHtml(weather.condition)}
                </div>

                <div style="margin-top:8px;font-size:13px;color:#475569;">
                    Suhu: <strong>${escapeHtml(weather.temperature)}°C</strong><br>
                    Kelembapan: <strong>${escapeHtml(weather.humidity)}%</strong><br>
                    Curah hujan: <strong>${escapeHtml(weather.precipitation ?? 0)} mm</strong><br>
                    Kecepatan angin: <strong>${escapeHtml(weather.wind_speed)} km/jam</strong>
                </div>
            </div>
        `
        : `
            <div style="margin-top:12px;padding:12px;background:#F8FAFC;border-radius:12px;">
                <span>❔</span>
                <strong>Data cuaca tidak tersedia</strong>
            </div>
        `;

    const distanceInfo = !location.is_property && location.distance_km
        ? `<p style="margin:5px 0;color:#64748B;font-size:11px;">± ${escapeHtml(location.distance_km)} km dari penginapan</p>`
        : '';

    return `
        <div style="min-width:190px;font-family:Arial,sans-serif;">
            <h3 style="margin:0;color:#45685c;font-size:15px;font-weight:700;">
                ${escapeHtml(location.name)}
            </h3>

            <p style="margin:5px 0;color:#64748B;font-size:12px;">
                ${escapeHtml(location.category)} · ${escapeHtml(location.capital ?? '')}
            </p>

            ${distanceInfo}
            ${weatherSection}

            <div style="margin-top:10px;font-size:12px;color:#64748B;">
                Tingkat risiko:
                <strong style="color:${getRiskColor(location.riskLevel)};">
                    ${riskLevel} (${escapeHtml(riskScore)}/100)
                </strong>
            </div>
        </div>
    `;
}

function createWeatherIcon(location) {
    const weather = location.weather;
    const icon = weather?.available ? (weather.icon ?? '❔') : '❔';
    const borderColor = getRiskColor(location.riskLevel);
    const propertyClass = location.is_property ? ' weather-marker--property' : '';

    return L.divIcon({
        className: 'weather-marker-wrapper',
        html: `
            <div class="weather-marker${propertyClass}" style="border-color:${borderColor};">
                <span>${icon}</span>
            </div>
        `,
        iconSize: location.is_property ? [52, 52] : [44, 44],
        iconAnchor: location.is_property ? [26, 26] : [22, 22],
        popupAnchor: [0, -22],
    });
}

function drawLocations() {
    if (!map || !locationLayer) return;

    locationLayer.clearLayers();

    validLocations().forEach(location => {
        const marker = L.marker(
            [Number(location.lat), Number(location.lng)],
            {
                icon: createWeatherIcon(location),
                title: location.name,
            }
        );

        marker.bindPopup(
            () => popupContent(location),
            {
                maxWidth: 280,
            }
        );

        marker.on('click', () => {
            emit('select-location', location);
        });

        marker.addTo(locationLayer);
    });
}

function fitToLocations() {
    if (!map) return;

    const locations = validLocations();

    if (locations.length === 0) return;

    if (locations.length === 1) {
        map.setView([Number(locations[0].lat), Number(locations[0].lng)], 10);
        return;
    }

    const bounds = L.latLngBounds(
        locations.map(location => [Number(location.lat), Number(location.lng)])
    );

    map.fitBounds(bounds, {
        padding: [30, 30],
        maxZoom: 9,
    });
}

async function loadRadar() {
    try {
        const response = await fetch(
            'https://api.rainviewer.com/public/weather-maps.json'
        );

        if (!response.ok) {
            throw new Error('Radar tidak dapat dimuat');
        }

        const data = await response.json();
        const frames = data.radar?.past ?? [];

        if (!frames.length || !map) {
            return;
        }

        const latestFrame = frames[frames.length - 1];

        if (radarLayer) {
            map.removeLayer(radarLayer);
        }

        radarLayer = L.tileLayer(
            `${data.host}${latestFrame.path}/256/{z}/{x}/{y}/2/1_0.png`,
            {
                opacity: 0.55,
                maxZoom: 7,
                attribution: 'Radar: RainViewer',
            }
        );

        radarLayer.addTo(map);
    } catch (error) {
        console.error('Gagal memuat radar hujan:', error);
    }
}

async function initializeMap() {
    if (!mapElement.value) return;

    map = L.map(mapElement.value, {
        minZoom: 4,
        maxZoom: 12,
    });

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }
    ).addTo(map);

    locationLayer = L.layerGroup().addTo(map);

    drawLocations();
    fitToLocations();

    await loadRadar();

    await nextTick();
    map.invalidateSize();
}

onMounted(() => {
    initializeMap();
});

watch(
    () => props.locations,
    () => {
        if (!map) return;

        drawLocations();
        fitToLocations();
    },
    {
        deep: true,
    }
);

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
        locationLayer = null;
        radarLayer = null;
    }
});
</script>

<template>
    <div class="map-container">
        <div class="map-toolbar">
            <div>
                <h3>Peta Cuaca {{ province || 'Lokasi Penginapan' }}</h3>
                <p>
                    Ikon menunjukkan kondisi cuaca real Open-Meteo di titik penginapan dan kota-kota sekitarnya.
                </p>
            </div>

            <span class="map-status">
                <span class="status-dot"></span>
                {{ mapStatus }}
            </span>
        </div>

        <div ref="mapElement" class="leaflet-map"></div>

        <!-- LEGENDA CUACA -->
        <div class="weather-legend">
            <div class="legend-title">Keterangan ikon cuaca</div>

            <div class="legend-items">
                <span>☀️ Cerah</span>
                <span>⛅ Cerah berawan</span>
                <span>☁️ Mendung</span>
                <span>🌦️ Gerimis</span>
                <span>🌧️ Hujan</span>
                <span>⛈️ Hujan petir</span>
                <span>🌫️ Berkabut</span>
                <span>🌨️ Salju</span>
            </div>
        </div>

        <!-- LEGENDA RADAR -->
        <div class="radar-note">
            <span class="radar-dot"></span>
            Lapisan radar menunjukkan sebaran presipitasi dari RainViewer.
        </div>
    </div>
</template>

<style scoped>
.map-container {
    width: 100%;
    overflow: hidden;
    border-radius: 18px;
    background: #ffffff;
}

.map-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 18px 20px;
}

.map-toolbar h3 {
    color: #45685c;
    font-size: 16px;
    font-weight: 800;
}

.map-toolbar p {
    margin-top: 5px;
    color: #64748b;
    font-size: 12px;
}

.map-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    border-radius: 20px;
    background: #eef5f1;
    color: #527567;
    font-size: 11px;
    font-weight: 700;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #6b9484;
}

.leaflet-map {
    width: 100%;
    height: 560px;
    z-index: 1;
    background: #eaf1ed;
}

.weather-legend {
    padding: 16px 20px;
    border-top: 1px solid #e2e8f0;
}

.legend-title {
    margin-bottom: 12px;
    color: #334155;
    font-size: 12px;
    font-weight: 800;
}

.legend-items {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
}

.legend-items span {
    color: #475569;
    font-size: 12px;
}

.radar-note {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: #f3f8f5;
    color: #527567;
    font-size: 11px;
}

.radar-dot {
    width: 9px;
    height: 9px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #6b9484;
}
</style>

<style>
/* Ikon cuaca Leaflet */
.weather-marker-wrapper {
    background: transparent !important;
    border: none !important;
}

.weather-marker {
    display: flex;
    width: 42px;
    height: 42px;
    align-items: center;
    justify-content: center;
    border: 3px solid #6b9484;
    border-radius: 50%;
    background: white;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.22);
    font-size: 23px;
    transition: transform 0.2s ease;
}

.weather-marker--property {
    width: 50px;
    height: 50px;
    box-shadow: 0 0 0 4px rgba(4, 120, 87, 0.18), 0 4px 14px rgba(0, 0, 0, 0.28);
    font-size: 25px;
}

.weather-marker:hover {
    transform: scale(1.15);
}
</style>
