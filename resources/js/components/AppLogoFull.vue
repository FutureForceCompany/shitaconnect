<script setup lang="ts">
import { computed } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps<{
    /** Show "by Shita Health Systems" under the name. */
    tagline?: boolean;
}>();

const suffix = computed(() => (props.tagline ? '' : '-notagline'));
</script>

<template>
    <!-- Official horizontal logo: mark + SHITACONNECT wordmark. -->
    <img
        :src="`/brand/shitaconnect-logo-horizontal-light${suffix}.svg`"
        alt="ShitaConnect"
        class="object-contain dark:hidden"
        v-bind="$attrs"
    />
    <img
        :src="`/brand/shitaconnect-logo-horizontal-dark${suffix}.svg`"
        alt="ShitaConnect"
        class="hidden object-contain dark:block"
        v-bind="$attrs"
    />
</template>
