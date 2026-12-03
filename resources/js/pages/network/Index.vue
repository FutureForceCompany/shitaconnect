<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MessageSquare, UserPlus, Users } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import connectionRoutes from '@/routes/connections';
import messages from '@/routes/messages';
import type { Member } from '@/types';

type Row = { id: number; member: Member };

defineProps<{
    received: Row[];
    sent: Row[];
    connections: Row[];
    suggestions: Member[];
}>();

const options = { preserveScroll: true };

const invite = (id: number) =>
    router.post(connectionRoutes.store(id).url, {}, options);
const accept = (id: number) =>
    router.patch(connectionRoutes.accept(id).url, {}, options);
const remove = (id: number, question?: string) => {
    if (!question || confirm(question)) {
        router.delete(connectionRoutes.destroy(id).url, options);
    }
};
const message = (id: number) => router.post(messages.start(id).url);
</script>

<template>
    <Head title="Mon réseau" />

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-4">
            <Panel v-if="received.length" title="Invitations reçues">
                <ul class="space-y-4">
                    <li v-for="row in received" :key="row.id">
                        <MemberRow :member="row.member">
                            <Button size="sm" @click="accept(row.id)">
                                Accepter
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="remove(row.id)"
                            >
                                Ignorer
                            </Button>
                        </MemberRow>
                    </li>
                </ul>
            </Panel>

            <Panel :title="`Mes relations (${connections.length})`">
                <ul v-if="connections.length" class="space-y-4">
                    <li v-for="row in connections" :key="row.id">
                        <MemberRow :member="row.member">
                            <Button
                                size="sm"
                                variant="outline"
                                @click="message(row.member.id)"
                            >
                                <MessageSquare class="size-4" />
                                <span class="hidden sm:inline">Message</span>
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                class="text-muted-foreground"
                                @click="
                                    remove(
                                        row.id,
                                        'Retirer ce membre de votre réseau ?',
                                    )
                                "
                            >
                                Retirer
                            </Button>
                        </MemberRow>
                    </li>
                </ul>
                <EmptyState
                    v-else
                    :icon="Users"
                    title="Vous n’avez pas encore de relation"
                    description="Invitez des confrères parmi les suggestions pour suivre leurs publications et leur écrire."
                />
            </Panel>

            <Panel v-if="sent.length" title="Invitations envoyées">
                <ul class="space-y-4">
                    <li v-for="row in sent" :key="row.id">
                        <MemberRow :member="row.member">
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="remove(row.id)"
                            >
                                Annuler
                            </Button>
                        </MemberRow>
                    </li>
                </ul>
            </Panel>
        </div>

        <Panel title="Confrères à découvrir">
            <ul v-if="suggestions.length" class="space-y-4">
                <li v-for="member in suggestions" :key="member.id">
                    <MemberRow :member="member">
                        <Button
                            size="icon"
                            variant="outline"
                            :aria-label="`Inviter ${member.name}`"
                            @click="invite(member.id)"
                        >
                            <UserPlus class="size-4" />
                        </Button>
                    </MemberRow>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Aucune suggestion pour le moment.
            </p>
        </Panel>
    </div>
</template>
