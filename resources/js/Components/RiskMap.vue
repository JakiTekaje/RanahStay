
<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['select-location']);

const mapElement = ref(null);
const mapStatus = ref('Memuat peta...');
const weatherData = ref({});

let map = null;
let locationLayer = null;
let radarLayer = null;
let weatherRequestId = 0;

// Batas area pemantauan Sumatera Barat, termasuk Kepulauan Mentawai.
const sumbarBounds = L.latLngBounds(
    [-3.5, 98.5],
    [0.5, 101.9]
);

// Informasi cuaca berdasarkan kode WMO dari Open-Meteo.
function getWeatherInfo(code) {
    if (code === 0) {
        return {
            icon: '☀️',
            condition: 'Cerah',
        };
    }

    if (code === 1) {
        return {
            icon: '🌤️',
            condition: 'Cerah berawan',
        };
    }

    if (code === 2) {
        return {
            icon: '⛅',
            condition: 'Berawan sebagian',
        };
    }

    if (code === 3) {
        return {
            icon: '☁️',
            condition: 'Mendung',
        };
    }

    if (code === 45 || code === 48) {
        return {
            icon: '🌫️',
            condition: 'Berkabut',
        };
    }

    if ([51, 53, 55, 56, 57].includes(code)) {
        return {
            icon: '🌦️',
            condition: 'Gerimis',
        };
    }

    if ([61, 63, 65, 66, 67, 80, 81, 82].includes(code)) {
        return {
            icon: '🌧️',
            condition: 'Hujan',
        };
    }

    if ([71, 73, 75, 77, 85, 86].includes(code)) {
        return {
            icon: '🌨️',
            condition: 'Salju',
        };
    }

    if ([95, 96, 99].includes(code)) {
        return {
            icon: '⛈️',
            condition: 'Hujan petir',
        };
    }

    return {
        icon: '❔',
        condition: 'Kondisi tidak diketahui',
    };
}

// Warna garis penanda berdasarkan kategori risiko contoh.
function getRiskColor(level) {
    if (level === 'Tinggi') return '#DC2626';
    if (level === 'Sedang') return '#F59E0B';
    return '#078B5B';
}

// Memastikan koordinat berada dalam area peta.
function validLocations() {
    return props.locations.filter(location => {
        const lat = Number(location.lat);
        const lng = Number(location.lng);

        return (
            Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            sumbarBounds.contains([lat, lng])
        );
    });
}

// Mengambil kondisi cuaca aktual untuk setiap titik wilayah.
async function loadWeather() {
    const requestId = ++weatherRequestId;
    const locations = validLocations();

    const results = await Promise.all(
        locations.map(async location => {
            try {
                const url = new URL(
                    'https://api.open-meteo.com/v1/forecast'
                );

                url.search = new URLSearchParams({
                    latitude: location.lat,
                    longitude: location.lng,
                    current: [
                        'temperature_2m',
                        'relative_humidity_2m',
                        'precipitation',
                        'weather_code',
                        'wind_speed_10m',
                    ].join(','),
                    timezone: 'Asia/Jakarta',
                }).toString();

                const response = await fetch(url);

                if (!response.ok) {
                    throw new Error('Gagal mengambil data cuaca');
                }

                const data = await response.json();
                const current = data.current;

                return {
                    id: location.id,
                    ...getWeatherInfo(current.weather_code),
                    temperature: current.temperature_2m,
                    humidity: current.relative_humidity_2m,
                    precipitation: current.precipitation,
                    windSpeed: current.wind_speed_10m,
                    available: true,
                };
            } catch (error) {
                console.error(
                    `Gagal mengambil cuaca ${location.name}:`,
                    error
                );

                return {
                    id: location.id,
                    icon: '❔',
                    condition: 'Data cuaca tidak tersedia',
                    available: false,
                };
            }
        })
    );

    // Mengabaikan hasil permintaan lama jika ada perubahan filter.
    if (requestId !== weatherRequestId) return;

    const newWeatherData = {};

    results.forEach(item => {
        newWeatherData[item.id] = item;
    });

    weatherData.value = newWeatherData;

    drawLocations();

    const availableWeatherCount = results.filter((item) => item.available).length;

    if (locations.length === 0) {
        mapStatus.value = 'Tidak ada titik pemantauan yang valid';
    } else if (availableWeatherCount === 0) {
        mapStatus.value = 'Data cuaca tidak tersedia';
    } else if (availableWeatherCount < locations.length) {
        mapStatus.value = `Data cuaca tersedia untuk ${availableWeatherCount} dari ${locations.length} wilayah`;
    } else {
        mapStatus.value = 'Pemantauan cuaca Sumatera Barat';
    }
}

// Isi popup ketika ikon cuaca diklik.
function popupContent(location) {
    const weather = weatherData.value[location.id];

    const weatherSection = weather?.available
        ? `
            <div style="margin-top:12px;padding:12px;background:#F0F8F3;border-radius:12px;">
                <div style="font-size:14px;font-weight:700;color:#056653;">
                    ${weather.icon} ${weather.condition}
                </div>

                <div style="margin-top:8px;font-size:13px;color:#475569;">
                    Suhu: <strong>${weather.temperature}°C</strong><br>
                    Kelembapan: <strong>${weather.humidity}%</strong><br>
                    Curah hujan: <strong>${weather.precipitation} mm</strong><br>
                    Kecepatan angin: <strong>${weather.windSpeed} km/jam</strong>
                </div>
            </div>
        `
        : `
            <div style="margin-top:12px;padding:12px;background:#F8FAFC;border-radius:12px;">
                <span>${weather?.icon ?? '❔'}</span>
                <strong>${weather?.condition ?? 'Menunggu data cuaca'}</strong>
            </div>
        `;

    return `
        <div style="min-width:190px;font-family:Arial,sans-serif;">
            <h3 style="margin:0;color:#004D43;font-size:15px;font-weight:700;">
                ${location.name}
            </h3>

            <p style="margin:5px 0;color:#64748B;font-size:12px;">
                ${location.category} · ${location.capital ?? ''}
            </p>

            ${weatherSection}

            <div style="margin-top:10px;font-size:12px;color:#64748B;">
                Tingkat risiko contoh:
                <strong style="color:${getRiskColor(location.riskLevel)};">
                    ${location.riskLevel}
                </strong>
            </div>
        </div>
    `;
}

// Membuat ikon cuaca tanpa tulisan nama kota.
function createWeatherIcon(location) {
    const weather = weatherData.value[location.id];

    const icon = weather?.icon ?? '⏳';
    const borderColor = getRiskColor(location.riskLevel);

    return L.divIcon({
        className: 'weather-marker-wrapper',
        html: `
            <div class="weather-marker" style="border-color:${borderColor};">
                <span>${icon}</span>
            </div>
        `,
        iconSize: [44, 44],
        iconAnchor: [22, 22],
        popupAnchor: [0, -22],
    });
}

// Menampilkan semua ikon cuaca pada peta.
function drawLocations() {
    if (!map || !locationLayer) return;

    locationLayer.clearLayers();

    validLocations().forEach(location => {
        const marker = L.marker(
            [location.lat, location.lng],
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

// Menampilkan lapisan radar hujan.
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

// Inisialisasi peta.
async function initializeMap() {
    if (!mapElement.value) return;

    map = L.map(mapElement.value, {
        minZoom: 6,
        maxZoom: 12,
        maxBounds: sumbarBounds,
        maxBoundsViscosity: 0.8,
    });

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }
    ).addTo(map);

    map.fitBounds(sumbarBounds, {
        padding: [15, 15],
        maxZoom: 8,
    });

    locationLayer = L.layerGroup().addTo(map);

    drawLocations();

    mapStatus.value = 'Mengambil data cuaca...';

    await Promise.all([
        loadWeather(),
        loadRadar(),
    ]);

    await nextTick();
    map.invalidateSize();
}

onMounted(() => {
    initializeMap();
});

// Perbarui titik ketika filter atau data wilayah berubah.
watch(
    () => props.locations,
    () => {
        if (!map) return;

        drawLocations();
        loadWeather();
    },
    {
        deep: true,
    }
);

onBeforeUnmount(() => {
    weatherRequestId++;

    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div class="map-container">
        <div class="map-toolbar">
            <div>
                <h3>Peta Cuaca Sumatera Barat</h3>
                <p>
                    Ikon menunjukkan kondisi cuaca pada titik pemantauan.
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
                <span>🌤️ Cerah berawan</span>
                <span>☁️ Mendung</span>
                <span>🌧️ Hujan</span>
                <span>⛈️ Hujan petir</span>
                <span>🌫️ Kabut</span>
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
    color: #004D43;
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
    background: #E8F6EF;
    color: #056653;
    font-size: 11px;
    font-weight: 700;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #078B5B;
}

.leaflet-map {
    width: 100%;
    height: 560px;
    z-index: 1;
    background: #e8f0ed;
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
    background: #F0F8F3;
    color: #056653;
    font-size: 11px;
}

.radar-dot {
    width: 9px;
    height: 9px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #078B5B;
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
    border: 3px solid #078B5B;
    border-radius: 50%;
    background: white;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.22);
    font-size: 23px;
    transition: transform 0.2s ease;
}

.weather-marker:hover {
    transform: scale(1.15);
}
</style>
