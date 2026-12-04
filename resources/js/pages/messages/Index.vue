<script setup lang="ts">
import { Head, Link, useForm, usePoll } from '@inertiajs/vue3';
import { beep } from '@/lib/beep';
import { ArrowLeft, MessageSquare, Send } from '@lucide/vue';
import { nextTick, onMounted, ref, watch } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import { clock, longDate, timeAgo } from '@/lib/format';
import members from '@/routes/members';
import routes from '@/routes/messages';
import network from '@/routes/network';
import type { Member } from '@/types';

type Message = {
    id: number;
    body: string;
    mine: boolean;
    read: boolean;
    created_at: string;
};

const props = defineProps<{
    conversations: {
        id: number;
        member: Member;
        last_message: string | null;
        last_message_at: string | null;
        unread_count: number;
    }[];
    conversation: { id: number; member: Member; can_reply: boolean } | null;
    messages: Message[];
}>();

// No websockets yet: refresh the thread and the list every few seconds.
usePoll(5000, { only: ['conversations', 'messages', 'counters'] });

const form = useForm({ body: '' });
const thread = ref<HTMLElement | null>(null);

const scrollDown = () =>
    nextTick(() => {
        if (thread.value) {
            thread.value.scrollTop = thread.value.scrollHeight;
        }
    });

onMounted(scrollDown);
watch(() => props.messages.length, scrollDown);

// Rings when the other member writes while the conversation is open.
watch(
    () => props.messages[props.messages.length - 1],
    (last, before) => {
        if (last && before && last.id > before.id && !last.mine) {
            beep();
        }
    },
);

const send = () => {
    if (!props.conversation || !form.body.trim()) {
        return;
    }

    form.post(routes.store(props.conversation.id).url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const isNewDay = (index: number) =>
    index === 0 ||
    new Date(props.messages[index].created_at).toDateString() !==
        new Date(props.messages[index - 1].created_at).toDateString();
</script>

<template>
    <Head title="Messages" />

    <div
        class="grid h-[calc(100svh-11.5rem)] overflow-hidden rounded-xl border bg-card shadow-xs md:h-[calc(100svh-7.5rem)] md:grid-cols-[20rem_minmax(0,1fr)]"
    >
        <!-- Conversation list: full screen on phones until a thread is open. -->
        <aside
            class="flex min-h-0 flex-col border-r"
            :class="conversation ? 'hidden md:flex' : 'flex'"
        >
            <h1 class="border-b px-4 py-3 text-base font-semibold">Messages</h1>
            <ul v-if="conversations.length" class="flex-1 overflow-y-auto">
                <li v-for="item in conversations" :key="item.id">
                    <Link
                        :href="routes.show(item.id)"
                        class="flex items-center gap-3 border-b px-4 py-3 hover:bg-muted"
                        :class="conversation?.id === item.id ? 'bg-muted' : ''"
                    >
                        <MemberAvatar
                            :name="item.member.name"
                            :src="item.member.avatar"
                        />
                        <div class="min-w-0 flex-1">
                            <div
                                class="flex items-baseline justify-between gap-2"
                            >
                                <span class="truncate font-semibold">
                                    {{ item.member.name }}
                                </span>
                                <span
                                    class="shrink-0 text-xs text-muted-foreground"
                                >
                                    {{ timeAgo(item.last_message_at) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <p
                                    class="min-w-0 flex-1 truncate text-sm"
                                    :class="
                                        item.unread_count
                                            ? 'font-semibold'
                                            : 'text-muted-foreground'
                                    "
                                >
                                    {{ item.last_message }}
                                </p>
                                <span
                                    v-if="item.unread_count"
                                    class="min-w-5 rounded-full bg-brand px-1.5 text-center text-xs font-semibold text-primary-foreground"
                                >
                                    {{ item.unread_count }}
                                </span>
                            </div>
                        </div>
                    </Link>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="MessageSquare"
                title="Aucune conversation"
                description="Ouvrez le profil d’une relation pour lui écrire."
            >
                <Button variant="outline" as-child>
                    <Link :href="network.index()">Voir mon réseau</Link>
                </Button>
            </EmptyState>
        </aside>

        <section
            class="min-h-0 flex-col"
            :class="conversation ? 'flex' : 'hidden md:flex'"
        >
            <template v-if="conversation">
                <header class="flex items-center gap-3 border-b px-3 py-2.5">
                    <Link
                        :href="routes.index()"
                        class="p-1 text-muted-foreground md:hidden"
                        aria-label="Retour aux conversations"
                    >
                        <ArrowLeft class="size-5" />
                    </Link>
                    <MemberAvatar
                        :name="conversation.member.name"
                        :src="conversation.member.avatar"
                        size="sm"
                    />
                    <div class="min-w-0">
                        <Link
                            :href="members.show(conversation.member.id)"
                            class="block truncate font-semibold hover:underline"
                        >
                            {{ conversation.member.name }}
                        </Link>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                conversation.member.headline ||
                                conversation.member.profession
                            }}
                        </p>
                    </div>
                </header>

                <div
                    ref="thread"
                    class="flex-1 space-y-2 overflow-y-auto bg-background/60 p-4"
                    aria-live="polite"
                >
                    <template
                        v-for="(message, index) in messages"
                        :key="message.id"
                    >
                        <p
                            v-if="isNewDay(index)"
                            class="py-2 text-center text-xs text-muted-foreground"
                        >
                            {{ longDate(message.created_at) }}
                        </p>
                        <div
                            class="flex"
                            :class="
                                message.mine ? 'justify-end' : 'justify-start'
                            "
                        >
                            <div
                                class="max-w-[80%] rounded-2xl px-3.5 py-2 text-[15px]"
                                :class="
                                    message.mine
                                        ? 'rounded-br-sm bg-brand text-primary-foreground'
                                        : 'rounded-bl-sm border bg-card'
                                "
                            >
                                <p class="break-words whitespace-pre-line">
                                    {{ message.body }}
                                </p>
                                <p
                                    class="mt-0.5 text-right text-[10px] opacity-70"
                                >
                                    {{ clock(message.created_at) }}
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="message.mine && index === messages.length - 1"
                            class="pr-1 text-right text-xs text-muted-foreground"
                            data-test="receipt"
                        >
                            {{ message.read ? 'Lu' : 'Envoyé' }}
                        </p>
                    </template>
                    <p
                        v-if="!messages.length"
                        class="py-10 text-center text-sm text-muted-foreground"
                    >
                        Démarrez la conversation avec
                        {{ conversation.member.name }}.
                    </p>
                </div>

                <form
                    v-if="conversation.can_reply"
                    class="flex items-end gap-2 border-t p-3"
                    @submit.prevent="send"
                >
                    <textarea
                        v-model="form.body"
                        rows="1"
                        required
                        maxlength="5000"
                        placeholder="Écrire un message…"
                        aria-label="Écrire un message"
                        class="max-h-32 min-h-10 flex-1 resize-none rounded-2xl border border-input bg-transparent px-4 py-2 text-base outline-none focus-visible:border-ring md:text-sm"
                        @keydown.enter.exact.prevent="send"
                    />
                    <Button
                        type="submit"
                        size="icon"
                        :disabled="form.processing || !form.body.trim()"
                        aria-label="Envoyer"
                    >
                        <Send class="size-4" />
                    </Button>
                </form>
                <p
                    v-else
                    class="border-t p-3 text-center text-sm text-muted-foreground"
                >
                    Vous ne pouvez écrire qu’aux membres de votre réseau.
                </p>
            </template>

            <EmptyState
                v-else
                :icon="MessageSquare"
                title="Sélectionnez une conversation"
                class="m-auto"
            />
        </section>
    </div>
</template>
