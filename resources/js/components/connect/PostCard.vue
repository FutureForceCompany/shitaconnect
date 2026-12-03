<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    Ellipsis,
    Flag,
    Heart,
    Link2,
    MessageCircle,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import { ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import ReportDialog from '@/components/connect/ReportDialog.vue';
import TextArea from '@/components/connect/TextArea.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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

const editing = ref(false);
const editForm = useForm({ body: props.post.body });

const startEditing = () => {
    editForm.body = props.post.body;
    editing.value = true;
};

const saveEdit = () =>
    editForm.patch(posts.update(props.post.id).url, {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });

const reporting = ref(false);
const reportTarget = ref<{ type: 'post' | 'comment'; id: number }>({
    type: 'post',
    id: props.post.id,
});

const report = (type: 'post' | 'comment', id: number) => {
    reportTarget.value = { type, id };
    reporting.value = true;
};

// The link only works for verified members: sharing it never exposes the post.
const share = async () => {
    const url = window.location.origin + posts.show(props.post.id).url;

    try {
        if (navigator.share) {
            await navigator.share({ title: 'ShitaConnect', url });
        } else {
            await navigator.clipboard.writeText(url);
            toast.success('Lien copié.');
        }
    } catch {
        // Share sheet dismissed: nothing to do.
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
                <span v-if="post.edited" class="text-xs text-muted-foreground">
                    · modifié
                </span>
            </div>

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8 text-muted-foreground"
                        aria-label="Actions sur la publication"
                    >
                        <Ellipsis class="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem
                        v-if="post.can_edit"
                        @select="startEditing"
                    >
                        <Pencil class="size-4" /> Modifier
                    </DropdownMenuItem>
                    <DropdownMenuItem @select="share">
                        <Link2 class="size-4" /> Partager le lien
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="!post.can_edit"
                        @select="report('post', post.id)"
                    >
                        <Flag class="size-4" /> Signaler
                    </DropdownMenuItem>
                    <DropdownMenuItem v-if="post.can_delete" @select="remove">
                        <Trash2 class="size-4" /> Supprimer
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </header>

        <form
            v-if="editing"
            class="space-y-2 px-4 pb-3"
            @submit.prevent="saveEdit"
        >
            <TextArea
                v-model="editForm.body"
                rows="4"
                required
                maxlength="5000"
                aria-label="Modifier la publication"
            />
            <div class="flex gap-2">
                <Button type="submit" size="sm" :disabled="editForm.processing">
                    Enregistrer
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="editing = false"
                >
                    Annuler
                </Button>
            </div>
        </form>
        <p
            v-else
            class="px-4 pb-3 text-[15px] leading-relaxed whitespace-pre-line"
        >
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
                    <button
                        v-else
                        type="button"
                        class="mt-1 text-xs text-muted-foreground hover:underline"
                        @click="report('comment', item.id)"
                    >
                        Signaler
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
        <ReportDialog
            v-model:open="reporting"
            :target-type="reportTarget.type"
            :target-id="reportTarget.id"
        />
    </article>
</template>
