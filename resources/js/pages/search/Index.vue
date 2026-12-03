<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import OrganizationRow from '@/components/connect/OrganizationRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/search';
import type { Member, Option, Organization } from '@/types';

const props = defineProps<{
    filters: { q: string; profession: string | null };
    professions: Option[];
    members: Member[];
    organizations: Organization[];
}>();

const filters = reactive({
    q: props.filters.q,
    profession: props.filters.profession ?? '',
});

const apply = () => router.get(routes.index().url, filters);
</script>

<template>
    <Head title="Recherche" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Panel>
            <form
                class="grid gap-2 sm:grid-cols-[1fr_16rem_auto]"
                role="search"
                @submit.prevent="apply"
            >
                <Input
                    v-model="filters.q"
                    type="search"
                    placeholder="Nom, spécialité, ville…"
                    aria-label="Rechercher"
                />
                <NativeSelect
                    v-model="filters.profession"
                    :options="professions"
                    placeholder="Toutes les professions"
                    aria-label="Profession"
                    @change="apply"
                />
                <Button type="submit">Rechercher</Button>
            </form>
        </Panel>

        <Panel v-if="members.length" :title="`Membres (${members.length})`">
            <ul class="space-y-4">
                <li v-for="member in members" :key="member.id">
                    <MemberRow :member="member" />
                </li>
            </ul>
        </Panel>

        <Panel
            v-if="organizations.length"
            :title="`Organismes (${organizations.length})`"
        >
            <ul class="space-y-4">
                <li
                    v-for="organization in organizations"
                    :key="organization.id"
                >
                    <OrganizationRow :organization="organization" />
                </li>
            </ul>
        </Panel>

        <div
            v-if="!members.length && !organizations.length"
            class="rounded-xl border bg-card"
        >
            <EmptyState
                :icon="Search"
                :title="
                    filters.q || filters.profession
                        ? 'Aucun résultat'
                        : 'Recherchez un confrère ou un organisme'
                "
                description="Seuls les professionnels vérifiés et les organismes validés apparaissent dans la recherche."
            />
        </div>
    </div>
</template>
