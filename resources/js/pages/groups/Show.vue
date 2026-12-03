<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarPlus,
    Lock,
    MessagesSquare,
    Pencil,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import EventRow from '@/components/connect/EventRow.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import PostCard from '@/components/connect/PostCard.vue';
import PostComposer from '@/components/connect/PostComposer.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import eventRoutes from '@/routes/events';
import routes from '@/routes/groups';
import memberRoutes from '@/routes/groups/members';
import type { EventItem, Group, Member, Post } from '@/types';

type GroupMember = Member & { is_admin: boolean };

const props = defineProps<{
    group: Group & { rules: string | null };
    /** null: no link with the group. */
    standing: 'pending' | 'member' | 'admin' | null;
    posts: Post[] | null;
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    members: GroupMember[] | null;
    requests: Member[] | null;
    events: EventItem[] | null;
}>();

const page = usePage();
const me = computed(() => page.props.auth.user.id);
const isAdmin = computed(() => props.standing === 'admin');
const options = { preserveScroll: true };

const join = () => router.post(routes.join(props.group.slug).url, {}, options);

const leave = (question: string) => {
    if (confirm(question)) {
        router.delete(routes.leave(props.group.slug).url, options);
    }
};

const approve = (id: number) =>
    router.patch(memberRoutes.approve([props.group.slug, id]).url, {}, options);

const remove = (member: Member, question: string) => {
    if (confirm(question)) {
        router.delete(
            memberRoutes.destroy([props.group.slug, member.id]).url,
            options,
        );
    }
};

const setRole = (member: GroupMember) =>
    router.patch(
        memberRoutes.role([props.group.slug, member.id]).url,
        { role: member.is_admin ? 'member' : 'admin' },
        options,
    );

const destroy = () => {
    if (
        confirm(
            'Supprimer définitivement ce groupe et toutes ses discussions ?',
        )
    ) {
        router.delete(routes.destroy(props.group.slug).url);
    }
};
</script>

<template>
    <Head :title="group.name" />

    <div class="mx-auto max-w-5xl space-y-4">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div class="h-16 bg-brand sm:h-20" />
            <div
                class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6"
            >
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold">{{ group.name }}</h1>
                    <p
                        class="mt-1 flex items-center gap-1 text-sm text-muted-foreground"
                    >
                        <Lock
                            v-if="group.visibility === 'closed'"
                            class="size-3.5"
                        />
                        {{
                            group.visibility === 'closed'
                                ? 'Groupe sur demande'
                                : 'Groupe ouvert'
                        }}
                        · {{ group.members_count }} membre{{
                            group.members_count > 1 ? 's' : ''
                        }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <Button v-if="standing === null" @click="join">
                        {{
                            group.visibility === 'closed'
                                ? 'Demander à rejoindre'
                                : 'Rejoindre le groupe'
                        }}
                    </Button>
                    <Button
                        v-else-if="standing === 'pending'"
                        variant="outline"
                        @click="leave('Annuler votre demande ?')"
                    >
                        Demande envoyée · Annuler
                    </Button>
                    <template v-else>
                        <Button v-if="isAdmin" variant="outline" as-child>
                            <Link :href="routes.edit(group.slug)">
                                <Pencil class="size-4" /> Modifier
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            @click="leave('Quitter ce groupe ?')"
                        >
                            Quitter
                        </Button>
                    </template>
                </div>
            </div>
            <InputError
                :message="page.props.errors.group"
                class="px-4 pb-3 sm:px-6"
            />
        </section>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 space-y-4">
                <template v-if="posts">
                    <PostComposer
                        :group-id="group.id"
                        placeholder="Lancez une discussion dans le groupe…"
                    />
                    <PostCard
                        v-for="post in posts"
                        :key="post.id"
                        :post="post"
                    />
                    <div v-if="!posts.length" class="rounded-xl border bg-card">
                        <EmptyState
                            :icon="MessagesSquare"
                            title="Aucune discussion pour l’instant"
                            description="Posez la première question ou partagez un cas."
                        />
                    </div>
                    <Pager :previous="previousPageUrl" :next="nextPageUrl" />
                </template>
                <div v-else class="rounded-xl border bg-card">
                    <EmptyState
                        :icon="Lock"
                        title="Discussions réservées aux membres"
                        :description="
                            standing === 'pending'
                                ? 'Votre demande est en attente de validation par un administrateur du groupe.'
                                : 'Rejoignez le groupe pour lire et participer aux discussions.'
                        "
                    />
                </div>
            </div>

            <aside class="space-y-4">
                <Panel title="À propos">
                    <p class="text-sm whitespace-pre-line">
                        {{ group.description }}
                    </p>
                    <template v-if="group.rules">
                        <h3 class="mt-4 text-sm font-semibold">Règles</h3>
                        <p
                            class="mt-1 text-sm whitespace-pre-line text-muted-foreground"
                        >
                            {{ group.rules }}
                        </p>
                    </template>
                </Panel>

                <Panel
                    v-if="requests?.length"
                    :title="`Demandes en attente (${requests.length})`"
                >
                    <ul class="space-y-4">
                        <li v-for="member in requests" :key="member.id">
                            <MemberRow :member="member">
                                <Button size="sm" @click="approve(member.id)">
                                    Accepter
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    @click="
                                        remove(
                                            member,
                                            `Refuser la demande de ${member.name} ?`,
                                        )
                                    "
                                >
                                    Refuser
                                </Button>
                            </MemberRow>
                        </li>
                    </ul>
                </Panel>

                <Panel v-if="events" title="Événements du groupe">
                    <template #actions>
                        <Button variant="ghost" size="sm" as-child>
                            <Link
                                :href="
                                    eventRoutes.create({
                                        query: { group: group.id },
                                    })
                                "
                                aria-label="Créer un événement du groupe"
                            >
                                <CalendarPlus class="size-4" />
                            </Link>
                        </Button>
                    </template>
                    <ul v-if="events.length" class="space-y-4">
                        <li v-for="event in events" :key="event.id">
                            <EventRow :event="event" />
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Aucun événement à venir.
                    </p>
                </Panel>

                <Panel v-if="members" :title="`Membres (${members.length})`">
                    <ul class="space-y-4">
                        <li v-for="member in members" :key="member.id">
                            <MemberRow :member="member">
                                <Badge
                                    v-if="member.is_admin"
                                    variant="secondary"
                                >
                                    Admin
                                </Badge>
                                <template v-if="isAdmin && member.id !== me">
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        @click="setRole(member)"
                                    >
                                        {{
                                            member.is_admin
                                                ? 'Retirer admin'
                                                : 'Nommer admin'
                                        }}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        @click="
                                            remove(
                                                member,
                                                `Retirer ${member.name} du groupe ?`,
                                            )
                                        "
                                    >
                                        Retirer
                                    </Button>
                                </template>
                            </MemberRow>
                        </li>
                    </ul>
                </Panel>
                <div
                    v-else
                    class="flex items-center gap-2 px-1 text-sm text-muted-foreground"
                >
                    <UsersRound class="size-4" />
                    La liste des membres est visible une fois dans le groupe.
                </div>

                <button
                    v-if="isAdmin"
                    type="button"
                    class="px-1 text-xs text-destructive hover:underline"
                    @click="destroy"
                >
                    Supprimer le groupe
                </button>
            </aside>
        </div>
    </div>
</template>
