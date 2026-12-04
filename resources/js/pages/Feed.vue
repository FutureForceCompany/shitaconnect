<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, Hash, Newspaper, Plus, X } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import FeedWidgets from '@/components/connect/FeedWidgets.vue';
import Pager from '@/components/connect/Pager.vue';
import PostCard from '@/components/connect/PostCard.vue';
import PostComposer from '@/components/connect/PostComposer.vue';
import ProfileCard from '@/components/connect/ProfileCard.vue';
import { Button } from '@/components/ui/button';
import { feed } from '@/routes';
import network from '@/routes/network';
import tags from '@/routes/tags';
import type { Organization, Post, Sidebar } from '@/types';

const props = defineProps<{
    scope: 'network' | 'all';
    tag: string | null;
    followsTag: boolean;
    posts: Post[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    postAs: Organization[];
    sidebar: Sidebar;
}>();

const toggleFollow = () => {
    if (props.tag) {
        router.post(tags.follow(props.tag).url, {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Accueil" />

    <div
        class="grid grid-cols-1 gap-4 md:grid-cols-[15rem_minmax(0,1fr)] xl:grid-cols-[15rem_minmax(0,1fr)_18rem]"
    >
        <aside class="hidden md:block">
            <!-- Below xl there is no right column: its widgets stack here. -->
            <div class="space-y-3 xl:sticky xl:top-20">
                <ProfileCard
                    :stats="sidebar.stats"
                    :completion="sidebar.completion"
                    :pages="sidebar.pages"
                />
                <FeedWidgets :sidebar="sidebar" class="xl:hidden" />
            </div>
        </aside>

        <div class="min-w-0 space-y-4">
            <PostComposer v-if="!tag" :post-as="postAs" />

            <div
                v-if="tag"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 shadow-xs"
            >
                <span
                    class="flex size-10 items-center justify-center rounded-lg bg-brand-soft"
                >
                    <Hash class="size-5 text-brand-ink" />
                </span>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-bold">#{{ tag }}</h1>
                    <p class="text-xs text-muted-foreground">
                        {{
                            followsTag
                                ? 'Ce sujet alimente votre fil « Mon réseau »'
                                : 'Publications de toute la communauté sur ce sujet'
                        }}
                    </p>
                </div>
                <Button
                    :variant="followsTag ? 'outline' : 'default'"
                    size="sm"
                    :aria-pressed="followsTag"
                    @click="toggleFollow"
                >
                    <component :is="followsTag ? Check : Plus" class="size-4" />
                    {{ followsTag ? 'Suivi' : 'Suivre' }}
                </Button>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="feed()" aria-label="Fermer">
                        <X class="size-4" />
                    </Link>
                </Button>
            </div>

            <div
                v-else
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

        <aside class="hidden xl:block">
            <div class="sticky top-20">
                <FeedWidgets :sidebar="sidebar" />
            </div>
        </aside>
    </div>
</template>
