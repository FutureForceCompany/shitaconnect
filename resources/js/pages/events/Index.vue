<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarDays, Plus } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import EventRow from '@/components/connect/EventRow.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/events';
import type { EventItem } from '@/types';

type Scope = 'upcoming' | 'mine' | 'past';

const props = defineProps<{
    events: EventItem[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    filters: { scope: Scope; city: string };
    /** Ids of the events the member attends. */
    attending: number[];
}>();

const city = ref(props.filters.city);

const tabs: { value: Scope; label: string }[] = [
    { value: 'upcoming', label: 'À venir' },
    { value: 'mine', label: 'Mes événements' },
    { value: 'past', label: 'Passés' },
];

const go = (scope: Scope) =>
    router.get(routes.index().url, { scope, city: city.value });
</script>

<template>
    <Head title="Événements" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">Événements</h1>
                <p class="text-sm text-muted-foreground">
                    Congrès, formations, webinaires et rencontres entre
                    professionnels de santé.
                </p>
            </div>
            <Button as-child>
                <Link :href="routes.create()">
                    <Plus class="size-4" /> Créer un événement
                </Link>
            </Button>
        </div>

        <Panel>
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center">
                <div
                    class="flex flex-1 gap-1 rounded-lg border p-1 text-sm"
                    role="tablist"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        role="tab"
                        :aria-selected="filters.scope === tab.value"
                        class="flex-1 rounded-md px-3 py-1.5"
                        :class="
                            filters.scope === tab.value
                                ? 'bg-brand font-semibold text-primary-foreground'
                                : 'text-muted-foreground'
                        "
                        @click="go(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>
                <form class="flex gap-2" @submit.prevent="go(filters.scope)">
                    <Input
                        v-model="city"
                        type="search"
                        placeholder="Ville"
                        aria-label="Filtrer par ville"
                        class="sm:w-36"
                    />
                    <Button type="submit" variant="outline">Filtrer</Button>
                </form>
            </div>

            <ul v-if="events.length" class="divide-y">
                <li
                    v-for="event in events"
                    :key="event.id"
                    class="py-3 first:pt-0"
                >
                    <EventRow
                        :event="event"
                        :attending="attending.includes(event.id)"
                    />
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="CalendarDays"
                title="Aucun événement"
                description="Créez le premier : une formation, une garde à organiser, une rencontre entre confrères."
            />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
