<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, UsersRound } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import GroupRow from '@/components/connect/GroupRow.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/groups';
import type { Group } from '@/types';

const props = defineProps<{
    mine: Group[];
    discover: Group[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    filters: { q: string };
}>();

const q = ref(props.filters.q);

const search = () =>
    router.get(routes.index().url, { q: q.value }, { preserveState: true });

const join = (group: Group) =>
    router.post(routes.join(group.slug).url, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Groupes" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">Groupes</h1>
                <p class="text-sm text-muted-foreground">
                    Des espaces de discussion entre confrères, par spécialité,
                    ville ou centre d’intérêt.
                </p>
            </div>
            <Button as-child>
                <Link :href="routes.create()">
                    <Plus class="size-4" /> Créer un groupe
                </Link>
            </Button>
        </div>

        <Panel :title="`Mes groupes (${mine.length})`">
            <ul v-if="mine.length" class="space-y-4">
                <li v-for="group in mine" :key="group.id">
                    <GroupRow :group="group" />
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="UsersRound"
                title="Vous n’avez rejoint aucun groupe"
                description="Rejoignez un groupe ci-dessous ou créez le vôtre."
            />
        </Panel>

        <Panel title="Découvrir">
            <form
                class="mb-4 flex gap-2"
                role="search"
                @submit.prevent="search"
            >
                <Input
                    v-model="q"
                    type="search"
                    placeholder="Rechercher un groupe"
                    aria-label="Rechercher un groupe"
                />
                <Button type="submit" variant="outline">Rechercher</Button>
            </form>
            <ul v-if="discover.length" class="space-y-4">
                <li v-for="group in discover" :key="group.id">
                    <GroupRow :group="group">
                        <Button
                            size="sm"
                            variant="outline"
                            @click="join(group)"
                        >
                            {{
                                group.visibility === 'closed'
                                    ? 'Demander à rejoindre'
                                    : 'Rejoindre'
                            }}
                        </Button>
                    </GroupRow>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Aucun autre groupe à découvrir.
            </p>
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
