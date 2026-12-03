<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Flag } from '@lucide/vue';
import AdminNav from '@/components/connect/AdminNav.vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import routes from '@/routes/admin/reports';
import type { Member } from '@/types';

defineProps<{
    reports: {
        id: number;
        target_type: 'post' | 'comment' | 'member';
        reason: string;
        details: string | null;
        created_at: string;
        reporter: Member;
        target: { excerpt: string | null; author: Member; url: string } | null;
    }[];
}>();

const kinds = {
    post: 'Publication',
    comment: 'Commentaire',
    member: 'Profil',
};

const confirmations = {
    dismiss: 'Classer ce signalement sans suite ?',
    remove: 'Supprimer définitivement ce contenu ?',
    suspend: 'Suspendre ce membre ? Il perdra immédiatement l’accès au réseau.',
};

const resolve = (id: number, action: keyof typeof confirmations) => {
    if (confirm(confirmations[action])) {
        router.patch(
            routes.resolve(id).url,
            { action },
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <Head title="Signalements" />

    <div class="mx-auto max-w-4xl space-y-4">
        <h1 class="text-xl font-bold">Administration</h1>
        <AdminNav />

        <Panel :title="`Signalements à traiter (${reports.length})`">
            <ul v-if="reports.length" class="divide-y">
                <li
                    v-for="report in reports"
                    :key="report.id"
                    class="space-y-2 py-4 text-sm first:pt-0"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="secondary">
                            {{ kinds[report.target_type] }}
                        </Badge>
                        <span class="font-semibold">{{ report.reason }}</span>
                        <span class="text-xs text-muted-foreground">
                            signalé par {{ report.reporter.name }}
                            {{ timeAgo(report.created_at) }}
                        </span>
                    </div>
                    <p v-if="report.details" class="text-muted-foreground">
                        « {{ report.details }} »
                    </p>
                    <template v-if="report.target">
                        <div class="rounded-lg bg-muted p-3">
                            <p class="font-medium">
                                {{ report.target.author.name }}
                                <span class="font-normal text-muted-foreground">
                                    · {{ report.target.author.profession }}
                                </span>
                            </p>
                            <p
                                v-if="report.target.excerpt"
                                class="mt-1 whitespace-pre-line"
                            >
                                {{ report.target.excerpt }}
                            </p>
                            <Link
                                :href="report.target.url"
                                class="mt-1 inline-block text-xs text-brand-ink hover:underline"
                            >
                                Voir dans son contexte
                            </Link>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                size="sm"
                                variant="outline"
                                @click="resolve(report.id, 'dismiss')"
                            >
                                Classer sans suite
                            </Button>
                            <Button
                                v-if="report.target_type !== 'member'"
                                size="sm"
                                variant="outline"
                                @click="resolve(report.id, 'remove')"
                            >
                                Supprimer le contenu
                            </Button>
                            <Button
                                size="sm"
                                variant="destructive"
                                @click="resolve(report.id, 'suspend')"
                            >
                                Suspendre le membre
                            </Button>
                        </div>
                    </template>
                    <div v-else class="flex items-center gap-3">
                        <p class="text-muted-foreground">
                            Le contenu signalé a déjà été supprimé.
                        </p>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="resolve(report.id, 'dismiss')"
                        >
                            Classer
                        </Button>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="Flag"
                title="Aucun signalement en attente"
            />
        </Panel>
    </div>
</template>
