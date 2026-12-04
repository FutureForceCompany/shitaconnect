<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MessagesSquare, Plus } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import routes from '@/routes/advice';
import type { AdviceItem } from '@/types';

defineProps<{
    tab: 'inbox' | 'mine';
    requests: (AdviceItem & {
        threads_count: number;
        answered: boolean;
        mine: boolean;
    })[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
}>();
</script>

<template>
    <Head title="Avis entre confrères" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">Avis entre confrères</h1>
                <p class="text-sm text-muted-foreground">
                    Posez une question à une spécialité. Chaque réponse reste
                    privée entre vous et le confrère.
                </p>
            </div>
            <Button as-child class="shrink-0">
                <Link :href="routes.create()">
                    <Plus class="size-4" /> Demander un avis
                </Link>
            </Button>
        </div>

        <div class="flex gap-1 rounded-lg border bg-card p-1 text-sm">
            <Link
                v-for="item in [
                    { key: 'inbox', label: 'Demandes pour moi' },
                    { key: 'mine', label: 'Mes demandes' },
                ]"
                :key="item.key"
                :href="routes.index({ query: { tab: item.key } })"
                class="flex-1 rounded-md px-3 py-1.5 text-center"
                :class="
                    tab === item.key
                        ? 'bg-brand font-semibold text-primary-foreground'
                        : 'text-muted-foreground'
                "
            >
                {{ item.label }}
            </Link>
        </div>

        <Panel>
            <ul v-if="requests.length" class="divide-y">
                <li
                    v-for="item in requests"
                    :key="item.id"
                    class="py-4 first:pt-0 last:pb-0"
                >
                    <Link :href="routes.show(item.id)" class="group block">
                        <p class="font-semibold group-hover:underline">
                            {{ item.title }}
                        </p>
                        <p class="line-clamp-2 text-sm text-muted-foreground">
                            {{ item.body }}
                        </p>
                        <p
                            class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span v-if="!item.mine">{{
                                item.author.name
                            }}</span>
                            <span>
                                {{
                                    [
                                        item.profession ?? 'Toutes professions',
                                        item.specialty,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </span>
                            <span>{{ timeAgo(item.created_at) }}</span>
                            <Badge v-if="item.closed" variant="secondary">
                                Close
                            </Badge>
                            <Badge v-if="item.answered && !item.mine">
                                Vous avez répondu
                            </Badge>
                            <Badge v-if="item.mine" variant="secondary">
                                {{ item.threads_count }} avis reçu{{
                                    item.threads_count > 1 ? 's' : ''
                                }}
                            </Badge>
                        </p>
                    </Link>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="MessagesSquare"
                :title="
                    tab === 'mine'
                        ? 'Vous n’avez encore demandé aucun avis'
                        : 'Aucune demande pour votre spécialité'
                "
                description="Les demandes adressées à votre profession et à votre spécialité apparaissent ici."
            />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
