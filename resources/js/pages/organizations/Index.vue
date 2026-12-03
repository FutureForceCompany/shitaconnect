<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Plus } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import OrganizationRow from '@/components/connect/OrganizationRow.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/organizations';
import type { Option, Organization } from '@/types';

const props = defineProps<{
    organizations: Organization[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    mine: Organization[];
    types: Option[];
    filters: { type: string | null; q: string };
}>();

const filters = reactive({
    q: props.filters.q,
    type: props.filters.type ?? '',
});

const apply = () =>
    router.get(routes.index().url, filters, { preserveState: true });
</script>

<template>
    <Head title="Organismes" />

    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-bold">Organismes de santé</h1>
            <Button as-child>
                <Link :href="routes.create()">
                    <Plus class="size-4" /> Créer une page
                </Link>
            </Button>
        </div>

        <Panel v-if="mine.length" title="Pages que j’administre">
            <ul class="grid gap-4 sm:grid-cols-2">
                <li v-for="organization in mine" :key="organization.id">
                    <OrganizationRow :organization="organization" />
                </li>
            </ul>
        </Panel>

        <Panel>
            <form
                class="mb-4 grid gap-2 sm:grid-cols-[1fr_16rem_auto]"
                @submit.prevent="apply"
            >
                <Input
                    v-model="filters.q"
                    type="search"
                    placeholder="Nom ou ville"
                    aria-label="Nom ou ville"
                />
                <NativeSelect
                    v-model="filters.type"
                    :options="types"
                    placeholder="Tous les types"
                    aria-label="Type d’organisme"
                    @change="apply"
                />
                <Button type="submit" variant="outline">Filtrer</Button>
            </form>

            <ul v-if="organizations.length" class="grid gap-4 sm:grid-cols-2">
                <li
                    v-for="organization in organizations"
                    :key="organization.id"
                >
                    <OrganizationRow :organization="organization">
                        <span
                            v-if="organization.followers_count"
                            class="text-xs text-muted-foreground"
                        >
                            {{ organization.followers_count }} abonné{{
                                organization.followers_count > 1 ? 's' : ''
                            }}
                        </span>
                    </OrganizationRow>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="Building2"
                title="Aucun organisme trouvé"
                description="Hôpitaux, cliniques, pharmacies, laboratoires, facultés, ordres… Créez la page de votre établissement."
            />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
