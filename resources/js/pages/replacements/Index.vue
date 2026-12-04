<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarRange, Plus } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dayDate } from '@/lib/format';
import routes from '@/routes/replacements';
import type { Option, ReplacementItem } from '@/types';

const props = defineProps<{
    scope: 'open' | 'mine';
    replacements: (ReplacementItem & {
        candidates_count: number;
        applied: boolean;
        mine: boolean;
    })[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    filters: { profession: string | null; region: string };
    professions: Option[];
    regions: Option[];
}>();

const filters = reactive({
    profession: props.filters.profession ?? '',
    region: props.filters.region,
});

const apply = () => router.get(routes.index().url, filters);
</script>

<template>
    <Head title="Remplacements et gardes" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">Remplacements et gardes</h1>
                <p class="text-sm text-muted-foreground">
                    Publiez vos dates : les confrères disponibles de votre
                    région sont prévenus.
                </p>
            </div>
            <Button as-child class="shrink-0">
                <Link :href="routes.create()">
                    <Plus class="size-4" /> Publier des dates
                </Link>
            </Button>
        </div>

        <div class="flex gap-1 rounded-lg border bg-card p-1 text-sm">
            <Link
                v-for="item in [
                    { key: 'open', label: 'À pourvoir' },
                    { key: 'mine', label: 'Mes annonces' },
                ]"
                :key="item.key"
                :href="routes.index({ query: { scope: item.key } })"
                class="flex-1 rounded-md px-3 py-1.5 text-center"
                :class="
                    scope === item.key
                        ? 'bg-brand font-semibold text-primary-foreground'
                        : 'text-muted-foreground'
                "
            >
                {{ item.label }}
            </Link>
        </div>

        <Panel>
            <form
                v-if="scope === 'open'"
                class="mb-4 grid gap-2 sm:grid-cols-2"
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
                    v-model="filters.region"
                    :options="regions"
                    placeholder="Toutes les régions"
                    aria-label="Région"
                    @change="apply"
                />
            </form>

            <ul v-if="replacements.length" class="divide-y">
                <li
                    v-for="item in replacements"
                    :key="item.id"
                    class="py-4 first:pt-0 last:pb-0"
                >
                    <Link :href="routes.show(item.id)" class="group block">
                        <p class="font-semibold group-hover:underline">
                            {{ item.kind }} ·
                            {{
                                [item.profession, item.specialty]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="text-sm">
                            {{ item.city }} · du
                            {{ dayDate(item.starts_on) }} au
                            {{ dayDate(item.ends_on) }}
                        </p>
                        <p
                            class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                        >
                            <span v-if="!item.mine">{{
                                item.author.name
                            }}</span>
                            <Badge v-if="item.filled" variant="secondary">
                                Pourvu
                            </Badge>
                            <Badge v-else-if="!item.open" variant="secondary">
                                Terminé
                            </Badge>
                            <Badge v-if="item.applied">
                                Vous vous êtes proposé
                            </Badge>
                            <Badge v-if="item.mine" variant="secondary">
                                {{ item.candidates_count }} proposition{{
                                    item.candidates_count > 1 ? 's' : ''
                                }}
                            </Badge>
                        </p>
                    </Link>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="CalendarRange"
                title="Aucune date à pourvoir"
                description="Indiquez « Disponible pour des remplacements » sur votre profil pour être prévenu des nouvelles annonces de votre région."
            />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
