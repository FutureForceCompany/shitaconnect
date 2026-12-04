<script setup lang="ts">
import SelectBox from '@/components/connect/SelectBox.vue';
import type { Option } from '@/types';

/**
 * Select bound to a list of { value, label }. `placeholder` is what the field
 * shows when empty; unless the field is `required`, a cross empties it again
 * (that is how a filter goes back to "all").
 */
const model = defineModel<string | number | null>();

defineProps<{
    options: Option[];
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    id?: string;
    name?: string;
}>();

defineEmits<{ change: [] }>();
</script>

<template>
    <SelectBox
        :id="id"
        v-model="model"
        :name="name"
        :options="options"
        :placeholder="placeholder"
        :clearable="placeholder !== undefined && !required"
        :disabled="disabled"
        @change="$emit('change')"
    />
</template>
