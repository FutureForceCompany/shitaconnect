<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import SelectBox from '@/components/connect/SelectBox.vue';
import type { SelectOption } from '@/components/connect/SelectBox.vue';
import { loadRegions } from '@/lib/cities';
import type { City, Region } from '@/lib/cities';

/** City of the reference list, searchable and grouped by region. */
const model = defineModel<string | null>({ default: '' });

const props = defineProps<{
    /** Text of the empty field; with it the choice can be emptied again. */
    placeholder?: string;
    /** Only list the cities of this region. */
    region?: string | null;
    required?: boolean;
    id?: string;
    name?: string;
}>();

const emit = defineEmits<{ picked: [city: City | null]; change: [] }>();

const regions = ref<Region[]>([]);

onMounted(async () => (regions.value = await loadRegions()));

const options = computed<SelectOption[]>(() =>
    regions.value
        .filter((entry) => !props.region || entry.region === props.region)
        .flatMap((entry) =>
            entry.cities.map((city) => ({
                value: city.name,
                label: city.name,
                group: entry.region,
            })),
        ),
);

const onChange = () => {
    emit(
        'picked',
        regions.value
            .flatMap((entry) => entry.cities)
            .find((city) => city.name === model.value) ?? null,
    );
    emit('change');
};
</script>

<template>
    <SelectBox
        :id="id"
        v-model="model"
        :name="name"
        :options="options"
        :placeholder="placeholder ?? 'Choisir une ville…'"
        :clearable="!required"
        searchable
        @change="onChange"
    />
</template>
