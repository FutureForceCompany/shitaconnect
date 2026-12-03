<script setup lang="ts">
defineProps<{ title?: string }>();
</script>

<template>
    <section class="rounded-xl border bg-card text-card-foreground shadow-xs">
        <header
            v-if="title || $slots.actions"
            class="flex items-center justify-between gap-3 border-b px-4 py-3"
        >
            <h2 class="text-base font-semibold">{{ title }}</h2>
            <div class="flex items-center gap-2"><slot name="actions" /></div>
        </header>
        <div class="p-4"><slot /></div>
    </section>
</template>
