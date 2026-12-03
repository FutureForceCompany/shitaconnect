<script setup lang="ts">
import AppLogoFull from '@/components/AppLogoFull.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <!-- Mark alone on phones, full logo from the sm breakpoint. -->
    <span class="sm:hidden"><AppLogoIcon class="h-9 w-auto shrink-0" /></span>
    <span class="hidden sm:block"
        ><AppLogoFull class="h-8 w-auto shrink-0"
    /></span>
</template>
