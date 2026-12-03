<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- Placeholder mark (amber tile + medical cross) until the official ShitaConnect logo pack is dropped in. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 48 48"
        :class="className"
        v-bind="$attrs"
        role="img"
        aria-label="ShitaConnect"
    >
        <rect width="48" height="48" rx="12" fill="#FFC23D" />
        <path
            fill="#1F1A0B"
            d="M20 10h8a2 2 0 0 1 2 2v6h6a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-6v6a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2v-6h-6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h6v-6a2 2 0 0 1 2-2Z"
        />
        <circle cx="24" cy="24" r="4" fill="#FFC23D" />
    </svg>
</template>
