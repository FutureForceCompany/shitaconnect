<script setup lang="ts">
import type { Option } from '@/types';

const model = defineModel<string | number | null>();

defineProps<{ options: Option[]; placeholder?: string }>();
</script>

<template>
    <select
        v-model="model"
        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 md:text-sm dark:bg-card"
    >
        <option v-if="placeholder !== undefined" value="">
            {{ placeholder }}
        </option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
