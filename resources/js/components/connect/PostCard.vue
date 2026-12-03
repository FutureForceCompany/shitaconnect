<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    Bookmark,
    ChevronDown,
    Ellipsis,
    Flag,
    HeartHandshake,
    Lightbulb,
    Link2,
    MessageCircle,
    PartyPopper,
    Pencil,
    Repeat2,
    ThumbsUp,
    Trash2,
    UsersRound,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import { computed, nextTick, ref } from 'vue';
import CommentItem from '@/components/connect/CommentItem.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import PostBody from '@/components/connect/PostBody.vue';
import ReportDialog from '@/components/connect/ReportDialog.vue';
import TextArea from '@/components/connect/TextArea.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { timeAgo } from '@/lib/format';
import comments from '@/routes/comments';
import groups from '@/routes/groups';
import members from '@/routes/members';
import organizations from '@/routes/organizations';
import posts from '@/routes/posts';
import saved from '@/routes/saved';
import type { Post, ReactionKind } from '@/types';

const props = defineProps<{ post: Post; expanded?: boolean }>();

const showComments = ref(props.expanded ?? false);
const form = useForm({ body: '' });

// Mirrors App\Enums\Reaction.
const reactions = [
    { value: 'like', label: 'J’aime', icon: ThumbsUp },
    { value: 'bravo', label: 'Bravo', icon: PartyPopper },
    { value: 'support', label: 'Soutien', icon: HeartHandshake },
    { value: 'insightful', label: 'Instructif', icon: Lightbulb },
] as const;

const currentReaction = computed(
    () =>
        reactions.find((item) => item.value === props.post.reaction) ??
        reactions[0],
);

// Sending the reaction already set removes it.
const react = (reaction: ReactionKind) =>
    router.post(
        posts.like(props.post.id).url,
        { reaction },
        { preserveScroll: true },
    );

const toggleSaved = () =>
    router.post(
        saved.toggle().url,
        { item_type: 'post', item_id: props.post.id },
        { preserveScroll: true },
    );

const reposting = ref(false);
const repostForm = useForm({ body: '' });

const repost = () =>
    repostForm.post(posts.share(props.post.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            repostForm.reset();
            reposting.value = false;
        },
    });

const plural = (count: number, word: string) =>
    `${count} ${word}${count > 1 ? 's' : ''}`;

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

const likeComment = (id: number) =>
    router.post(comments.like(id).url, {}, { preserveScroll: true });

// Id of the top-level comment being replied to.
const replyingTo = ref<number | null>(null);
const replyForm = useForm({ body: '', parent_id: 0 });
const replyInput = ref<HTMLInputElement[]>([]);

const startReply = async (commentId: number) => {
    replyingTo.value = commentId;
    replyForm.parent_id = commentId;
    await nextTick();
    replyInput.value[0]?.focus();
};

const sendReply = () =>
    replyForm.post(posts.comment(props.post.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            replyForm.reset();
            replyingTo.value = null;
        },
    });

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
                <Link
                    v-if="post.group"
                    :href="groups.show(post.group.slug)"
                    class="ml-1 inline-flex max-w-full items-center gap-1 rounded-full bg-brand-soft px-2 py-0.5 align-middle text-xs font-medium hover:underline"
                >
                    <UsersRound class="size-3" />
                    <span class="truncate">{{ post.group.name }}</span>
                </Link>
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
                :required="!post.is_repost"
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
        <template v-else>
            <PostBody v-if="post.body" :text="post.body" class="px-4 pb-3" />
        </template>

        <img
            v-if="post.image"
            :src="post.image"
            alt=""
            class="max-h-[32rem] w-full border-y object-cover"
            loading="lazy"
        />

        <div v-if="post.is_repost" class="px-4 pb-3">
            <div
                v-if="post.shared"
                class="overflow-hidden rounded-lg border"
                data-test="shared-post"
            >
                <div class="flex items-center gap-2 p-3 pb-2">
                    <MemberAvatar
                        :name="
                            post.shared.organization?.name ??
                            post.shared.author.name
                        "
                        :src="
                            post.shared.organization?.logo ??
                            post.shared.author.avatar
                        "
                        :square="!!post.shared.organization"
                        size="sm"
                    />
                    <div class="min-w-0">
                        <Link
                            :href="posts.show(post.shared.id)"
                            class="block truncate text-sm font-semibold hover:underline"
                        >
                            {{
                                post.shared.organization?.name ??
                                post.shared.author.name
                            }}
                        </Link>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                post.shared.author.headline ||
                                post.shared.author.profession
                            }}
                            · {{ timeAgo(post.shared.created_at) }}
                        </p>
                    </div>
                </div>
                <PostBody :text="post.shared.body" class="px-3 pb-3" />
                <img
                    v-if="post.shared.image"
                    :src="post.shared.image"
                    alt=""
                    class="max-h-96 w-full border-t object-cover"
                    loading="lazy"
                />
            </div>
            <p
                v-else
                class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
            >
                La publication d’origine n’est plus disponible.
            </p>
        </div>

        <p
            v-if="post.likes_count || post.comments_count || post.reposts_count"
            class="flex flex-wrap gap-x-3 px-4 pb-2 text-xs text-muted-foreground"
        >
            <span v-if="post.likes_count">
                {{ plural(post.likes_count, 'réaction') }}
            </span>
            <button
                v-if="post.comments_count"
                type="button"
                class="ml-auto hover:underline"
                @click="showComments = !showComments"
            >
                {{ plural(post.comments_count, 'commentaire') }}
            </button>
            <span v-if="post.reposts_count">
                {{ plural(post.reposts_count, 'republication') }}
            </span>
        </p>

        <footer class="grid grid-cols-4 border-t px-1 py-1">
            <div class="flex items-center justify-center">
                <Button
                    variant="ghost"
                    size="sm"
                    class="px-2"
                    :class="
                        post.reaction
                            ? 'font-semibold text-brand-ink'
                            : 'text-muted-foreground'
                    "
                    :aria-pressed="!!post.reaction"
                    @click="react(post.reaction ?? 'like')"
                >
                    <component :is="currentReaction.icon" class="size-4" />
                    <span class="hidden sm:inline">
                        {{ currentReaction.label }}
                    </span>
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-7 text-muted-foreground"
                            aria-label="Choisir une réaction"
                        >
                            <ChevronDown class="size-3.5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start">
                        <DropdownMenuItem
                            v-for="item in reactions"
                            :key="item.value"
                            @select="react(item.value)"
                        >
                            <component :is="item.icon" class="size-4" />
                            {{ item.label }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            <Button
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                :aria-expanded="showComments"
                @click="showComments = !showComments"
            >
                <MessageCircle class="size-4" />
                <span class="hidden sm:inline">Commenter</span>
            </Button>
            <Button
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                :disabled="!!post.group"
                :title="
                    post.group
                        ? 'Une publication de groupe reste dans le groupe'
                        : undefined
                "
                @click="reposting = true"
            >
                <Repeat2 class="size-4" />
                <span class="hidden sm:inline">Republier</span>
            </Button>
            <Button
                variant="ghost"
                size="sm"
                :class="
                    post.saved
                        ? 'font-semibold text-brand-ink'
                        : 'text-muted-foreground'
                "
                :aria-pressed="post.saved"
                @click="toggleSaved"
            >
                <Bookmark
                    class="size-4"
                    :class="post.saved ? 'fill-current' : ''"
                />
                <span class="hidden sm:inline">
                    {{ post.saved ? 'Enregistré' : 'Enregistrer' }}
                </span>
            </Button>
        </footer>

        <div v-if="showComments" class="space-y-3 border-t p-4">
            <div v-for="item in post.comments" :key="item.id" class="space-y-2">
                <CommentItem
                    :comment="item"
                    @like="likeComment(item.id)"
                    @reply="startReply(item.id)"
                    @remove="removeComment(item.id)"
                    @report="report('comment', item.id)"
                />
                <div
                    v-if="item.replies.length || replyingTo === item.id"
                    class="ml-10 space-y-2"
                >
                    <CommentItem
                        v-for="reply in item.replies"
                        :key="reply.id"
                        :comment="reply"
                        small
                        @like="likeComment(reply.id)"
                        @reply="startReply(item.id)"
                        @remove="removeComment(reply.id)"
                        @report="report('comment', reply.id)"
                    />
                    <form
                        v-if="replyingTo === item.id"
                        class="flex gap-2"
                        @submit.prevent="sendReply"
                    >
                        <input
                            ref="replyInput"
                            v-model="replyForm.body"
                            type="text"
                            required
                            maxlength="2000"
                            :placeholder="`Répondre à ${item.author.name}…`"
                            aria-label="Votre réponse"
                            class="h-8 min-w-0 flex-1 rounded-full border border-input bg-transparent px-3 text-base outline-none focus-visible:border-ring md:text-sm"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            variant="outline"
                            :disabled="replyForm.processing"
                        >
                            Répondre
                        </Button>
                    </form>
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
        <Dialog v-model:open="reposting">
            <DialogContent>
                <form class="grid gap-4" @submit.prevent="repost">
                    <DialogHeader>
                        <DialogTitle>Republier</DialogTitle>
                        <DialogDescription>
                            La publication apparaîtra dans le fil de votre
                            réseau, avec votre commentaire si vous en ajoutez
                            un.
                        </DialogDescription>
                    </DialogHeader>
                    <TextArea
                        v-model="repostForm.body"
                        rows="3"
                        maxlength="5000"
                        placeholder="Ajouter un commentaire (facultatif)"
                        aria-label="Commentaire de republication"
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="reposting = false"
                        >
                            Annuler
                        </Button>
                        <Button type="submit" :disabled="repostForm.processing">
                            Republier
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
        <ReportDialog
            v-model:open="reporting"
            :target-type="reportTarget.type"
            :target-id="reportTarget.id"
        />
    </article>
</template>
