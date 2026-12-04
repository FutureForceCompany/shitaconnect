<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import type { CircleMarker, Map as LeafletMap } from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    latitude: number | null;
    longitude: number | null;
    /** Where to look when no pin is set yet (the chosen city). */
    center?: { lat: number; lng: number } | null;
    /** Clicking the map moves the pin. */
    editable?: boolean;
}>();

const emit = defineEmits<{ move: [latitude: number, longitude: number] }>();

// Centre of Morocco, shown until a city or a pin is known.
const fallback = { lat: 31.8, lng: -7.1 };
const tiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const attribution =
    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const element = ref<HTMLDivElement | null>(null);
let map: LeafletMap | null = null;
let marker: CircleMarker | null = null;
let leaflet: typeof import('leaflet') | null = null;

const drawPin = () => {
    if (!map || !leaflet) {
        return;
    }

    marker?.remove();
    marker = null;

    if (props.latitude !== null && props.longitude !== null) {
        marker = leaflet
            .circleMarker([props.latitude, props.longitude], {
                radius: 10,
                color: '#0b1a2e',
                weight: 3,
                fillColor: '#ffc23d',
                fillOpacity: 1,
            })
            .addTo(map);
    }
};

onMounted(async () => {
    leaflet = await import('leaflet');

    if (!element.value) {
        return;
    }

    const pinned = props.latitude !== null && props.longitude !== null;
    const start = pinned
        ? { lat: props.latitude!, lng: props.longitude! }
        : (props.center ?? fallback);

    map = leaflet
        .map(element.value, { scrollWheelZoom: false })
        .setView([start.lat, start.lng], pinned ? 16 : props.center ? 12 : 5);
    leaflet.tileLayer(tiles, { attribution, maxZoom: 19 }).addTo(map);
    drawPin();

    if (props.editable) {
        map.on('click', (event) =>
            emit(
                'move',
                Number(event.latlng.lat.toFixed(6)),
                Number(event.latlng.lng.toFixed(6)),
            ),
        );
    }
});

watch(() => [props.latitude, props.longitude], drawPin);

// Choosing another city moves the view while no pin is set.
watch(
    () => props.center,
    (center) => {
        if (map && center && props.latitude === null) {
            map.setView([center.lat, center.lng], 12);
        }
    },
);

onBeforeUnmount(() => map?.remove());
</script>

<template>
    <div
        ref="element"
        class="isolate h-64 w-full overflow-hidden rounded-lg border"
        :class="editable ? 'cursor-crosshair' : ''"
        data-test="map"
    />
</template>
