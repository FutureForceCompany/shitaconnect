<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Bookmark } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import JobRow from '@/components/connect/JobRow.vue';
import Panel from '@/components/connect/Panel.vue';
import PostCard from '@/components/connect/PostCard.vue';
import type { Job, Post } from '@/types';

defineProps<{ posts: Post[]; jobs: Job[] }>();
</script>

<template>
    <Head title="Éléments enregistrés" />

    <div class="mx-auto max-w-3xl space-y-4">
        <h1 class="text-xl font-bold">Éléments enregistrés</h1>

        <Panel v-if="jobs.length" :title="`Offres (${jobs.length})`">
            <ul class="divide-y">
                <li v-for="job in jobs" :key="job.id" class="py-3 first:pt-0">
                    <JobRow :job="job" />
                </li>
            </ul>
        </Panel>

        <template v-if="posts.length">
            <h2 class="px-1 pt-2 text-base font-semibold">
                Publications ({{ posts.length }})
            </h2>
            <PostCard v-for="post in posts" :key="post.id" :post="post" />
        </template>

        <div
            v-if="!posts.length && !jobs.length"
            class="rounded-xl border bg-card"
        >
            <EmptyState
                :icon="Bookmark"
                title="Rien d’enregistré pour l’instant"
                description="Enregistrez une publication ou une offre pour la retrouver ici. Vous seul voyez cette liste."
            />
        </div>
    </div>
</template>
