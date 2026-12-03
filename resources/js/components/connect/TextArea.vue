<script setup lang="ts">
const model = defineModel<string | null>();
</script>

<template>
    <textarea
        v-model="model"
        class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
    />
</template>
