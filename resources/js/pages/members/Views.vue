<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { timeAgo } from '@/lib/format';
import type { Member } from '@/types';

defineProps<{ views: { member: Member; viewed_at: string }[] }>();
</script>

<template>
    <Head title="Vues du profil" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div>
            <h1 class="text-xl font-bold">Qui a consulté votre profil</h1>
            <p class="text-sm text-muted-foreground">
                Sur les 90 derniers jours. Seuls des professionnels vérifiés
                peuvent voir votre profil.
            </p>
        </div>

        <Panel>
            <ul v-if="views.length" class="space-y-4">
                <li v-for="view in views" :key="view.member.id">
                    <MemberRow :member="view.member">
                        <span class="text-xs text-muted-foreground">
                            {{ timeAgo(view.viewed_at) }}
                        </span>
                    </MemberRow>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="Eye"
                title="Aucune visite pour l’instant"
                description="Complétez votre profil et publiez pour gagner en visibilité auprès de vos confrères."
            />
        </Panel>
    </div>
</template>
