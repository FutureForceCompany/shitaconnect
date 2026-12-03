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
    <!-- Official ShitaConnect mark (cross and panther), one file per theme. -->
    <img
        src="/brand/shitaconnect-icon-light.svg"
        alt="ShitaConnect"
        :class="[className, 'object-contain dark:hidden']"
        v-bind="$attrs"
    />
    <img
        src="/brand/shitaconnect-icon-dark.svg"
        alt="ShitaConnect"
        :class="[className, 'hidden object-contain dark:block']"
        v-bind="$attrs"
    />
</template>
