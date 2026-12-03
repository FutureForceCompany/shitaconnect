<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { feed } from '@/routes';

const props = defineProps<{ text: string }>();

// Splits the text so that #hashtags become links to the matching feed.
const parts = computed(() =>
    props.text
        .split(/((?<![\p{L}\p{N}_])#[\p{L}\p{N}_]{2,50})/gu)
        .filter(Boolean)
        .map((part) => ({
            text: part,
            tag: /^#[\p{L}\p{N}_]{2,50}$/u.test(part)
                ? part.slice(1).toLowerCase()
                : null,
        })),
);
</script>

<template>
    <p class="text-[15px] leading-relaxed whitespace-pre-line">
        <template v-for="(part, index) in parts" :key="index">
            <Link
                v-if="part.tag"
                :href="feed({ query: { tag: part.tag } })"
                class="font-medium text-brand-ink hover:underline"
            >
                {{ part.text }}
            </Link>
            <template v-else>{{ part.text }}</template>
        </template>
    </p>
</template>
