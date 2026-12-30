<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    latitude: {
        type: Number,
        default: null,
    },
    longitude: {
        type: Number,
        default: null,
    },
    location: {
        type: String,
        default: '',
    },
    riskLevel: {
        type: String,
        default: 'Rendah',
    },
});

const mapElement = ref(null);
let map = null;
let marker = null;

function riskColor(level) {
    if (level === 'Tinggi') return '#d9827d';
    if (level === 'Sedang') return '#dfb06b';
    return '#6b9484';
}

function render() {
    if (!map) return;

    const lat = Number(props.latitude);
    const lng = Number(props.longitude);

    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    map.setView([lat, lng], 11);

    if (marker) {
        marker.remove();
    }

    marker = L.marker([lat, lng], {
        icon: L.divIcon({
            className: 'mini-map-marker-wrapper',
            html: `<div class="mini-map-marker" style="border-color:${riskColor(props.riskLevel)};">🏠</div>`,
            iconSize: [42, 42],
            iconAnchor: [21, 21],
        }),
    }).addTo(map);

    if (props.location) {
        marker.bindTooltip(props.location);
    }
}

onMounted(() => {
    if (!mapElement.value) return;

    map = L.map(mapElement.value, {
        zoomControl: false,
        attributionControl: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(map);

    render();

    setTimeout(() => {
        if (map) map.invalidateSize();
    }, 150);
});

watch(
    () => [props.latitude, props.longitude, props.riskLevel, props.location],
    render
);

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
        marker = null;
    }
});
</script>

<template>
    <div ref="mapElement" class="mini-map"></div>
</template>

<style scoped>
.mini-map {
    width: 100%;
    height: 100%;
    min-height: 240px;
    z-index: 0;
    background: #e4ede8;
}
</style>

<style>
.mini-map-marker-wrapper {
    background: transparent !important;
    border: none !important;
}

.mini-map-marker {
    display: flex;
    width: 40px;
    height: 40px;
    align-items: center;
    justify-content: center;
    border: 3px solid #6b9484;
    border-radius: 50%;
    background: #ffffff;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.22);
    font-size: 20px;
}
</style>
