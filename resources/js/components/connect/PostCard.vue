<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Heart, MessageCircle, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import comments from '@/routes/comments';
import members from '@/routes/members';
import organizations from '@/routes/organizations';
import posts from '@/routes/posts';
import type { Post } from '@/types';

const props = defineProps<{ post: Post; expanded?: boolean }>();

const showComments = ref(props.expanded ?? false);
const form = useForm({ body: '' });

const like = () =>
    router.post(posts.like(props.post.id).url, {}, { preserveScroll: true });

const comment = () =>
    form.post(posts.comment(props.post.id).url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });

const remove = () => {
    if (confirm('Supprimer cette publication ?')) {
        router.delete(posts.destroy(props.post.id).url, {
            preserveScroll: true,
        });
    }
};

const removeComment = (id: number) =>
    router.delete(comments.destroy(id).url, { preserveScroll: true });
</script>

<template>
    <article class="rounded-xl border bg-card shadow-xs">
        <header class="flex items-start gap-3 p-4 pb-2">
            <Link
                v-if="post.organization"
                :href="organizations.show(post.organization.slug)"
            >
                <MemberAvatar
                    :name="post.organization.name"
                    :src="post.organization.logo"
                    square
                />
            </Link>
            <Link v-else :href="members.show(post.author.id)">
                <MemberAvatar
                    :name="post.author.name"
                    :src="post.author.avatar"
                />
            </Link>

            <div class="min-w-0 flex-1">
                <template v-if="post.organization">
                    <Link
                        :href="organizations.show(post.organization.slug)"
                        class="block truncate font-semibold hover:underline"
                    >
                        {{ post.organization.name }}
                    </Link>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ post.organization.type }} · publié par
                        {{ post.author.name }}
                    </p>
                </template>
                <template v-else>
                    <Link
                        :href="members.show(post.author.id)"
                        class="block truncate font-semibold hover:underline"
                    >
                        {{ post.author.name }}
                    </Link>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ post.author.headline || post.author.profession }}
                    </p>
                </template>
                <Link
                    :href="posts.show(post.id)"
                    class="text-xs text-muted-foreground hover:underline"
                >
                    {{ timeAgo(post.created_at) }}
                </Link>
            </div>

            <Button
                v-if="post.can_delete"
                variant="ghost"
                size="icon"
                class="size-8 text-muted-foreground"
                aria-label="Supprimer la publication"
                @click="remove"
            >
                <Trash2 class="size-4" />
            </Button>
        </header>

        <p class="px-4 pb-3 text-[15px] leading-relaxed whitespace-pre-line">
            {{ post.body }}
        </p>

        <img
            v-if="post.image"
            :src="post.image"
            alt=""
            class="max-h-[32rem] w-full border-y object-cover"
            loading="lazy"
        />

        <footer class="flex items-center gap-1 border-t px-2 py-1">
            <Button
                variant="ghost"
                size="sm"
                :class="post.liked ? 'text-brand-ink' : 'text-muted-foreground'"
                :aria-pressed="post.liked"
                @click="like"
            >
                <Heart
                    class="size-4"
                    :class="post.liked ? 'fill-current' : ''"
                />
                {{ post.likes_count || '' }} J’aime
            </Button>
            <Button
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                :aria-expanded="showComments"
                @click="showComments = !showComments"
            >
                <MessageCircle class="size-4" />
                {{ post.comments_count || '' }} Commenter
            </Button>
        </footer>

        <div v-if="showComments" class="space-y-3 border-t p-4">
            <div
                v-for="item in post.comments"
                :key="item.id"
                class="flex gap-2"
            >
                <Link :href="members.show(item.author.id)">
                    <MemberAvatar
                        :name="item.author.name"
                        :src="item.author.avatar"
                        size="sm"
                    />
                </Link>
                <div class="min-w-0 flex-1 rounded-lg bg-muted px-3 py-2">
                    <div class="flex items-baseline justify-between gap-2">
                        <Link
                            :href="members.show(item.author.id)"
                            class="truncate text-sm font-semibold hover:underline"
                        >
                            {{ item.author.name }}
                        </Link>
                        <span class="shrink-0 text-xs text-muted-foreground">
                            {{ timeAgo(item.created_at) }}
                        </span>
                    </div>
                    <p class="text-sm whitespace-pre-line">{{ item.body }}</p>
                    <button
                        v-if="item.can_delete"
                        type="button"
                        class="mt-1 text-xs text-muted-foreground hover:underline"
                        @click="removeComment(item.id)"
                    >
                        Supprimer
                    </button>
                </div>
            </div>

            <form class="flex gap-2" @submit.prevent="comment">
                <input
                    v-model="form.body"
                    type="text"
                    required
                    maxlength="2000"
                    placeholder="Ajouter un commentaire…"
                    aria-label="Ajouter un commentaire"
                    class="h-9 min-w-0 flex-1 rounded-full border border-input bg-transparent px-4 text-base outline-none focus-visible:border-ring md:text-sm"
                />
                <Button type="submit" size="sm" :disabled="form.processing">
                    Envoyer
                </Button>
            </form>
        </div>
    </article>
</template>
