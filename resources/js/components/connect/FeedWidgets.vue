<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import { eventDate } from '@/lib/format';
import { feed } from '@/routes';
import connections from '@/routes/connections';
import events from '@/routes/events';
import groups from '@/routes/groups';
import jobs from '@/routes/jobs';
import members from '@/routes/members';
import network from '@/routes/network';
import organizations from '@/routes/organizations';
import type { Sidebar } from '@/types';

defineProps<{ sidebar: Sidebar }>();

const options = { preserveScroll: true };

const invite = (id: number) =>
    router.post(connections.store(id).url, {}, options);

const follow = (slug: string) =>
    router.post(organizations.follow(slug).url, {}, options);
</script>

<template>
    <div class="space-y-3">
        <section
            v-if="sidebar.suggestions.length"
            class="rounded-xl border bg-card p-4 shadow-xs"
        >
            <h2 class="text-sm font-semibold">Confrères à connaître</h2>
            <ul class="mt-3 space-y-3">
                <li
                    v-for="member in sidebar.suggestions"
                    :key="member.id"
                    class="flex items-start gap-2"
                >
                    <Link :href="members.show(member.id)" class="shrink-0">
                        <MemberAvatar
                            :name="member.name"
                            :src="member.avatar"
                            size="sm"
                        />
                    </Link>
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="members.show(member.id)"
                            class="block truncate text-sm font-semibold hover:underline"
                        >
                            {{ member.name }}
                        </Link>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ member.headline || member.profession }}
                        </p>
                        <Button
                            size="sm"
                            variant="outline"
                            class="mt-1.5 h-7 rounded-full px-3 text-xs"
                            @click="invite(member.id)"
                        >
                            <Plus class="size-3.5" /> Se connecter
                        </Button>
                    </div>
                </li>
            </ul>
            <Link
                :href="network.index()"
                class="mt-3 block text-xs font-medium text-muted-foreground hover:underline"
            >
                Voir toutes les suggestions
            </Link>
        </section>

        <section
            v-if="sidebar.organizations.length"
            class="rounded-xl border bg-card p-4 shadow-xs"
        >
            <h2 class="text-sm font-semibold">Organismes à suivre</h2>
            <ul class="mt-3 space-y-3">
                <li
                    v-for="organization in sidebar.organizations"
                    :key="organization.id"
                    class="flex items-start gap-2"
                >
                    <Link
                        :href="organizations.show(organization.slug)"
                        class="shrink-0"
                    >
                        <MemberAvatar
                            :name="organization.name"
                            :src="organization.logo"
                            size="sm"
                            square
                        />
                    </Link>
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="organizations.show(organization.slug)"
                            class="block truncate text-sm font-semibold hover:underline"
                        >
                            {{ organization.name }}
                        </Link>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                [organization.type, organization.city]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <Button
                            size="sm"
                            variant="outline"
                            class="mt-1.5 h-7 rounded-full px-3 text-xs"
                            @click="follow(organization.slug)"
                        >
                            <Plus class="size-3.5" /> Suivre
                        </Button>
                    </div>
                </li>
            </ul>
        </section>

        <section class="rounded-xl border bg-card p-4 shadow-xs">
            <h2 class="text-sm font-semibold">Événements à venir</h2>
            <ul v-if="sidebar.events.length" class="mt-2">
                <li v-for="event in sidebar.events" :key="event.id">
                    <Link
                        :href="events.show(event.id)"
                        class="-mx-2 block rounded-md px-2 py-1.5 hover:bg-muted"
                    >
                        <span class="block truncate text-sm font-medium">
                            {{ event.title }}
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ eventDate(event.starts_at) }} ·
                            {{
                                event.format === 'online'
                                    ? 'En ligne'
                                    : (event.city ?? event.location)
                            }}
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="mt-2 text-xs text-muted-foreground">
                Aucun événement programmé.
            </p>
            <Link
                :href="events.index()"
                class="mt-2 block text-xs font-medium text-muted-foreground hover:underline"
            >
                Voir tous les événements
            </Link>
        </section>

        <section class="rounded-xl border bg-card p-4 shadow-xs">
            <h2 class="text-sm font-semibold">Mes groupes</h2>
            <ul v-if="sidebar.groups.length" class="mt-2">
                <li v-for="group in sidebar.groups" :key="group.id">
                    <Link
                        :href="groups.show(group.slug)"
                        class="-mx-2 block truncate rounded-md px-2 py-1.5 text-sm font-medium hover:bg-muted"
                    >
                        {{ group.name }}
                    </Link>
                </li>
            </ul>
            <Link
                :href="groups.index()"
                class="mt-2 block text-xs font-medium text-muted-foreground hover:underline"
            >
                {{
                    sidebar.groups.length
                        ? 'Voir tous les groupes'
                        : 'Découvrir les groupes'
                }}
            </Link>
        </section>

        <section
            v-if="sidebar.followed_tags.length"
            class="rounded-xl border bg-card p-4 shadow-xs"
        >
            <h2 class="text-sm font-semibold">Sujets suivis</h2>
            <ul class="mt-2 flex flex-wrap gap-1.5">
                <li v-for="tag in sidebar.followed_tags" :key="tag">
                    <Link
                        :href="feed({ query: { tag } })"
                        class="block rounded-full bg-brand-soft px-2.5 py-1 text-xs font-medium hover:underline"
                    >
                        #{{ tag }}
                    </Link>
                </li>
            </ul>
        </section>

        <section
            v-if="sidebar.trends.length"
            class="rounded-xl border bg-card p-4 shadow-xs"
        >
            <h2 class="text-sm font-semibold">Sujets du moment</h2>
            <ul class="mt-2">
                <li v-for="trend in sidebar.trends" :key="trend.tag">
                    <Link
                        :href="feed({ query: { tag: trend.tag } })"
                        class="-mx-2 block rounded-md px-2 py-1.5 hover:bg-muted"
                    >
                        <span class="block text-sm font-medium">
                            #{{ trend.tag }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ trend.posts }} publication{{
                                trend.posts > 1 ? 's' : ''
                            }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section
            v-if="sidebar.jobs.length"
            class="rounded-xl border bg-card p-4 shadow-xs"
        >
            <h2 class="text-sm font-semibold">Offres récentes</h2>
            <ul class="mt-2">
                <li v-for="job in sidebar.jobs" :key="job.id">
                    <Link
                        :href="jobs.show(job.id)"
                        class="-mx-2 block rounded-md px-2 py-1.5 hover:bg-muted"
                    >
                        <span class="block truncate text-sm font-medium">
                            {{ job.title }}
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{
                                [
                                    job.organization.name,
                                    job.city,
                                    job.contract_type,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                    </Link>
                </li>
            </ul>
            <Link
                :href="jobs.index()"
                class="mt-2 block text-xs font-medium text-muted-foreground hover:underline"
            >
                Voir toutes les offres
            </Link>
        </section>

        <p class="px-2 text-center text-xs text-muted-foreground">
            ShitaConnect · le réseau réservé aux professionnels de santé
        </p>
    </div>
</template>
