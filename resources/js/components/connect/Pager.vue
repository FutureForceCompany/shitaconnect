<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps<{ previous: string | null; next: string | null }>();
</script>

<template>
    <nav
        v-if="previous || next"
        class="flex items-center justify-between gap-2"
        aria-label="Pagination"
    >
        <Button v-if="previous" variant="outline" as-child>
            <Link :href="previous">Plus récents</Link>
        </Button>
        <span v-else />
        <Button v-if="next" variant="outline" as-child>
            <Link :href="next">Voir la suite</Link>
        </Button>
    </nav>
</template>
