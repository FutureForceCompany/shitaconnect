<script setup lang="ts">
import { getInitials } from '@/composables/useInitials';

withDefaults(
    defineProps<{
        name: string;
        src?: string | null;
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
        square?: boolean;
    }>(),
    { src: null, size: 'md', square: false },
);

const sizes = {
    xs: 'size-6 text-[10px]',
    sm: 'size-8 text-xs',
    md: 'size-11 text-sm',
    lg: 'size-16 text-lg',
    xl: 'size-28 text-3xl',
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center overflow-hidden bg-brand-soft font-semibold text-brand-ink ring-1 ring-border"
        :class="[sizes[size], square ? 'rounded-lg' : 'rounded-full']"
    >
        <img
            v-if="src"
            :src="src"
            :alt="name"
            class="size-full object-cover"
            loading="lazy"
        />
        <span v-else aria-hidden="true">{{ getInitials(name) }}</span>
    </span>
</template>
