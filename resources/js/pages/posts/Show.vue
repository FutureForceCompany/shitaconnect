<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PostCard from '@/components/connect/PostCard.vue';
import { feed } from '@/routes';
import type { Post } from '@/types';

defineProps<{ post: Post }>();
</script>

<template>
    <Head title="Publication" />

    <div class="mx-auto max-w-2xl space-y-3">
        <Link
            :href="feed()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:underline"
        >
            <ArrowLeft class="size-4" /> Retour à l’accueil
        </Link>
        <PostCard :post="post" expanded />
    </div>
</template>
