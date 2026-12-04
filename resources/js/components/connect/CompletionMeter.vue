<script setup lang="ts">
defineProps<{ percent: number }>();
</script>

<template>
    <div
        class="h-2 overflow-hidden rounded-full bg-muted"
        role="progressbar"
        aria-label="Profil complété"
        :aria-valuenow="percent"
        aria-valuemin="0"
        aria-valuemax="100"
    >
        <div
            class="h-full rounded-full bg-brand transition-[width]"
            :style="{ width: `${percent}%` }"
        />
    </div>
</template>
