<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import type { LayerGroup, Map as LeafletMap } from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export type Pin = {
    id: number;
    name: string;
    detail: string;
    url: string;
    lat: number;
    lng: number;
    highlighted: boolean;
};

const props = defineProps<{ pins: Pin[] }>();

const tiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const attribution =
    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const element = ref<HTMLDivElement | null>(null);
let map: LeafletMap | null = null;
let layer: LayerGroup | null = null;
let leaflet: typeof import('leaflet') | null = null;

const escape = (text: string) =>
    text.replace(
        /[&<>"']/g,
        (char) =>
            ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            })[char]!,
    );

const draw = () => {
    if (!map || !leaflet || !layer) {
        return;
    }

    layer.clearLayers();

    for (const pin of props.pins) {
        leaflet
            .circleMarker([pin.lat, pin.lng], {
                radius: pin.highlighted ? 11 : 8,
                color: '#0b1a2e',
                weight: 2,
                fillColor: pin.highlighted ? '#16a34a' : '#ffc23d',
                fillOpacity: 1,
            })
            .bindPopup(
                `<a href="${escape(pin.url)}" style="font-weight:600">${escape(pin.name)}</a><br>${escape(pin.detail)}`,
            )
            .addTo(layer);
    }

    if (props.pins.length) {
        map.fitBounds(
            leaflet.latLngBounds(props.pins.map((pin) => [pin.lat, pin.lng])),
            { padding: [30, 30], maxZoom: 15 },
        );
    } else {
        map.setView([31.8, -7.1], 5);
    }
};

onMounted(async () => {
    leaflet = await import('leaflet');

    if (!element.value) {
        return;
    }

    map = leaflet.map(element.value, { scrollWheelZoom: false });
    leaflet.tileLayer(tiles, { attribution, maxZoom: 19 }).addTo(map);
    layer = leaflet.layerGroup().addTo(map);
    draw();
});

watch(() => props.pins, draw);

onBeforeUnmount(() => map?.remove());
</script>

<template>
    <div
        ref="element"
        class="isolate h-80 w-full overflow-hidden rounded-xl border sm:h-96"
        data-test="directory-map"
    />
</template>
