<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BriefcaseBusiness, Plus } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import JobRow from '@/components/connect/JobRow.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/jobs';
import type { Job, Option } from '@/types';

const props = defineProps<{
    jobs: Job[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    professions: Option[];
    contractTypes: Option[];
    filters: {
        profession: string | null;
        contract: string | null;
        city: string;
    };
    canPublish: boolean;
}>();

const filters = reactive({
    profession: props.filters.profession ?? '',
    contract: props.filters.contract ?? '',
    city: props.filters.city,
});

const apply = () =>
    router.get(routes.index().url, filters, { preserveState: true });
</script>

<template>
    <Head title="Offres" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-bold">Offres et remplacements</h1>
            <div class="flex flex-wrap justify-end gap-2">
                <Button variant="outline" as-child>
                    <Link :href="routes.mine()">Mes candidatures</Link>
                </Button>
                <Button v-if="canPublish" as-child>
                    <Link :href="routes.create()">
                        <Plus class="size-4" /> Publier une offre
                    </Link>
                </Button>
            </div>
        </div>

        <Panel>
            <form
                class="mb-4 grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto]"
                @submit.prevent="apply"
            >
                <NativeSelect
                    v-model="filters.profession"
                    :options="professions"
                    placeholder="Toutes les professions"
                    aria-label="Profession"
                    @change="apply"
                />
                <NativeSelect
                    v-model="filters.contract"
                    :options="contractTypes"
                    placeholder="Tous les contrats"
                    aria-label="Type de contrat"
                    @change="apply"
                />
                <Input
                    v-model="filters.city"
                    placeholder="Ville"
                    aria-label="Ville"
                />
                <Button type="submit" variant="outline">Filtrer</Button>
            </form>

            <ul v-if="jobs.length" class="divide-y">
                <li v-for="job in jobs" :key="job.id" class="py-4 first:pt-0">
                    <JobRow :job="job" />
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="BriefcaseBusiness"
                title="Aucune offre ne correspond"
                description="Les établissements vérifiés publient ici leurs postes, gardes, remplacements et stages."
            />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
