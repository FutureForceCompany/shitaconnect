<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import PostBody from '@/components/connect/PostBody.vue';
import { timeAgo } from '@/lib/format';
import members from '@/routes/members';
import type { PostCommentBase } from '@/types';

defineProps<{ comment: PostCommentBase; small?: boolean }>();

defineEmits<{ like: []; reply: []; remove: []; report: [] }>();
</script>

<template>
    <div class="flex gap-2">
        <Link :href="members.show(comment.author.id)" class="shrink-0">
            <MemberAvatar
                :name="comment.author.name"
                :src="comment.author.avatar"
                :size="small ? 'xs' : 'sm'"
            />
        </Link>
        <div class="min-w-0 flex-1">
            <div class="rounded-lg bg-muted px-3 py-2">
                <div class="flex items-baseline justify-between gap-2">
                    <Link
                        :href="members.show(comment.author.id)"
                        class="truncate text-sm font-semibold hover:underline"
                    >
                        {{ comment.author.name }}
                    </Link>
                    <span class="shrink-0 text-xs text-muted-foreground">
                        {{ timeAgo(comment.created_at) }}
                    </span>
                </div>
                <PostBody
                    :text="comment.body"
                    :mentions="comment.mentions"
                    compact
                />
                <a
                    v-if="comment.image"
                    :href="comment.image"
                    target="_blank"
                    rel="noopener"
                    class="mt-2 block"
                >
                    <img
                        :src="comment.image"
                        alt="Image jointe au commentaire"
                        loading="lazy"
                        class="max-h-60 rounded-md border object-cover"
                    />
                </a>
            </div>
            <div
                class="mt-1 flex flex-wrap gap-x-3 px-3 text-xs text-muted-foreground"
            >
                <button
                    type="button"
                    class="hover:underline"
                    :class="comment.liked ? 'font-semibold text-brand-ink' : ''"
                    :aria-pressed="comment.liked"
                    @click="$emit('like')"
                >
                    J’aime<template v-if="comment.likes_count">
                        · {{ comment.likes_count }}</template
                    >
                </button>
                <button
                    type="button"
                    class="hover:underline"
                    @click="$emit('reply')"
                >
                    Répondre
                </button>
                <button
                    v-if="comment.can_delete"
                    type="button"
                    class="hover:underline"
                    @click="$emit('remove')"
                >
                    Supprimer
                </button>
                <button
                    v-else
                    type="button"
                    class="hover:underline"
                    @click="$emit('report')"
                >
                    Signaler
                </button>
            </div>
        </div>
    </div>
</template>
