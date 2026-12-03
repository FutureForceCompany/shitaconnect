<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, BriefcaseBusiness } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import JobRow from '@/components/connect/JobRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import routes from '@/routes/jobs';
import type { Job } from '@/types';

defineProps<{
    applications: { id: number; created_at: string; job: Job }[];
    offers: (Job & { applications_count: number })[];
}>();

const withdraw = (job: Job) => {
    if (confirm(`Retirer votre candidature pour « ${job.title} » ?`)) {
        router.delete(routes.withdraw(job.id).url, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Mes candidatures et offres" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Link
            :href="routes.index()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:underline"
        >
            <ArrowLeft class="size-4" /> Toutes les offres
        </Link>

        <Panel :title="`Mes candidatures (${applications.length})`">
            <ul v-if="applications.length" class="divide-y">
                <li
                    v-for="application in applications"
                    :key="application.id"
                    class="py-3 first:pt-0"
                >
                    <JobRow :job="application.job" />
                    <div
                        class="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                    >
                        <span>
                            Envoyée {{ timeAgo(application.created_at) }}
                        </span>
                        <Badge
                            v-if="!application.job.is_open"
                            variant="destructive"
                        >
                            Offre clôturée
                        </Badge>
                        <button
                            type="button"
                            class="ml-auto hover:underline"
                            @click="withdraw(application.job)"
                        >
                            Retirer ma candidature
                        </button>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="BriefcaseBusiness"
                title="Vous n’avez pas encore postulé"
                description="Vos candidatures envoyées apparaîtront ici."
            />
        </Panel>

        <Panel
            v-if="offers.length"
            :title="`Offres de mes organismes (${offers.length})`"
        >
            <ul class="divide-y">
                <li
                    v-for="offer in offers"
                    :key="offer.id"
                    class="py-3 first:pt-0"
                >
                    <JobRow :job="offer" />
                    <div
                        class="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                    >
                        <span>
                            {{ offer.applications_count }} candidature{{
                                offer.applications_count > 1 ? 's' : ''
                            }}
                        </span>
                        <Badge v-if="!offer.is_open" variant="destructive">
                            Clôturée
                        </Badge>
                        <Button
                            size="sm"
                            variant="outline"
                            class="ml-auto"
                            as-child
                        >
                            <Link :href="routes.edit(offer.id)">Modifier</Link>
                        </Button>
                    </div>
                </li>
            </ul>
        </Panel>
    </div>
</template>
