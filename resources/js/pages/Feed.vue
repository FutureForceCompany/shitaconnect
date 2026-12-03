<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Newspaper } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Pager from '@/components/connect/Pager.vue';
import PostCard from '@/components/connect/PostCard.vue';
import PostComposer from '@/components/connect/PostComposer.vue';
import { Button } from '@/components/ui/button';
import { feed } from '@/routes';
import me from '@/routes/me';
import members from '@/routes/members';
import network from '@/routes/network';
import type { Organization, Post } from '@/types';

defineProps<{
    scope: 'network' | 'all';
    posts: Post[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    postAs: Organization[];
    stats: { connections: number; posts: number };
}>();

const user = computed(() => usePage().props.auth.user);
</script>

<template>
    <Head title="Accueil" />

    <div class="grid gap-4 md:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="hidden md:block">
            <div
                class="sticky top-20 overflow-hidden rounded-xl border bg-card shadow-xs"
            >
                <div class="h-14 bg-brand" />
                <div class="-mt-8 px-4 pb-4 text-center">
                    <Link :href="members.show(user.id)">
                        <MemberAvatar
                            :name="user.name"
                            :src="user.avatar"
                            size="lg"
                            class="ring-4 ring-card"
                        />
                    </Link>
                    <Link
                        :href="members.show(user.id)"
                        class="mt-2 block font-semibold hover:underline"
                    >
                        {{ user.name }}
                    </Link>
                    <p class="text-sm text-muted-foreground">
                        {{ user.headline || 'Complétez votre profil' }}
                    </p>
                </div>
                <dl class="border-t px-4 py-3 text-sm">
                    <Link
                        :href="network.index()"
                        class="flex justify-between py-1 hover:underline"
                    >
                        <dt class="text-muted-foreground">Relations</dt>
                        <dd class="font-semibold">{{ stats.connections }}</dd>
                    </Link>
                    <div class="flex justify-between py-1">
                        <dt class="text-muted-foreground">Publications</dt>
                        <dd class="font-semibold">{{ stats.posts }}</dd>
                    </div>
                </dl>
                <div class="border-t p-3">
                    <Button variant="outline" size="sm" class="w-full" as-child>
                        <Link :href="me.edit()">Modifier mon profil</Link>
                    </Button>
                </div>
            </div>
        </aside>

        <div class="space-y-4">
            <PostComposer :post-as="postAs" />

            <div
                class="flex gap-1 rounded-lg border bg-card p-1 text-sm"
                role="tablist"
            >
                <Link
                    :href="feed()"
                    role="tab"
                    :aria-selected="scope === 'network'"
                    class="flex-1 rounded-md px-3 py-1.5 text-center"
                    :class="
                        scope === 'network'
                            ? 'bg-brand font-semibold text-primary-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    Mon réseau
                </Link>
                <Link
                    :href="feed({ query: { scope: 'all' } })"
                    role="tab"
                    :aria-selected="scope === 'all'"
                    class="flex-1 rounded-md px-3 py-1.5 text-center"
                    :class="
                        scope === 'all'
                            ? 'bg-brand font-semibold text-primary-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    Toute la communauté
                </Link>
            </div>

            <PostCard v-for="post in posts" :key="post.id" :post="post" />

            <div v-if="!posts.length" class="rounded-xl border bg-card">
                <EmptyState
                    :icon="Newspaper"
                    title="Rien à afficher pour l’instant"
                    :description="
                        scope === 'network'
                            ? 'Ajoutez des confrères à votre réseau ou suivez des organismes pour voir leurs publications ici.'
                            : 'Soyez le premier à publier.'
                    "
                >
                    <Button v-if="scope === 'network'" as-child>
                        <Link :href="network.index()">
                            Développer mon réseau
                        </Link>
                    </Button>
                </EmptyState>
            </div>

            <Pager :previous="previousPageUrl" :next="nextPageUrl" />
        </div>
    </div>
</template>
