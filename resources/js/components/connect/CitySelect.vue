<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { loadRegions } from '@/lib/cities';
import type { City, Region } from '@/lib/cities';

const model = defineModel<string | null>({ default: '' });

const props = defineProps<{
    /** Label of the empty choice; omit to force a choice. */
    placeholder?: string;
    /** Only list the cities of this region. */
    region?: string | null;
}>();

const emit = defineEmits<{ picked: [city: City | null] }>();

const regions = ref<Region[]>([]);

onMounted(async () => (regions.value = await loadRegions()));

const visible = computed(() =>
    props.region
        ? regions.value.filter((entry) => entry.region === props.region)
        : regions.value,
);

// A value saved before the reference list existed stays selectable.
const legacy = computed(
    () =>
        !!model.value &&
        regions.value.length > 0 &&
        !regions.value.some((entry) =>
            entry.cities.some((city) => city.name === model.value),
        ),
);

const onChange = () =>
    emit(
        'picked',
        regions.value
            .flatMap((entry) => entry.cities)
            .find((city) => city.name === model.value) ?? null,
    );
</script>

<template>
    <select
        v-model="model"
        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 md:text-sm dark:bg-card"
        @change="onChange"
    >
        <option value="">{{ placeholder ?? 'Choisir une ville…' }}</option>
        <option v-if="legacy" :value="model">{{ model }}</option>
        <!-- Keeps the saved value selected while the list loads. -->
        <option v-if="model && !regions.length" :value="model">
            {{ model }}
        </option>
        <optgroup
            v-for="entry in visible"
            :key="entry.region"
            :label="entry.region"
        >
            <option
                v-for="city in entry.cities"
                :key="city.name"
                :value="city.name"
            >
                {{ city.name }}
            </option>
        </optgroup>
    </select>
</template>
