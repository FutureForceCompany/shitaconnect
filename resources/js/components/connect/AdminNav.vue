<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import members from '@/routes/admin/members';
import reports from '@/routes/admin/reports';
import verifications from '@/routes/admin/verifications';

const { isCurrentUrl } = useCurrentUrl();

const tabs = [
    { label: 'Vérifications', href: verifications.index().url },
    { label: 'Membres', href: members.index().url },
    { label: 'Signalements', href: reports.index().url },
];
</script>

<template>
    <nav class="flex gap-1 border-b" aria-label="Administration">
        <Link
            v-for="tab in tabs"
            :key="tab.href"
            :href="tab.href"
            class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
            :class="
                isCurrentUrl(tab.href)
                    ? 'border-brand text-foreground'
                    : 'border-transparent text-muted-foreground hover:text-foreground'
            "
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
