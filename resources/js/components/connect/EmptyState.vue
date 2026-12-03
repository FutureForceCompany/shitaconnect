<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{ icon?: LucideIcon; title: string; description?: string }>();
</script>

<template>
    <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
        <component
            :is="icon"
            v-if="icon"
            class="size-9 text-muted-foreground/70"
        />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-muted-foreground">
            {{ description }}
        </p>
        <div class="mt-2"><slot /></div>
    </div>
</template>
