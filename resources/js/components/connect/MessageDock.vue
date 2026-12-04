<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Check,
    CheckCheck,
    ChevronDown,
    ChevronUp,
    Maximize2,
    Minus,
    SendHorizontal,
    X,
} from '@lucide/vue';
import { nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { beep } from '@/lib/beep';
import { clock, timeAgo } from '@/lib/format';
import messageRoutes from '@/routes/messages';
import type { Member } from '@/types';

/**
 * Floating messaging of the desktop site: the list of conversations in the
 * bottom right corner and up to two chat windows next to it. It also rings
 * when a message arrives, on every screen size.
 */
defineProps<{ me: { name: string; avatar: string | null } }>();

type Summary = {
    id: number;
    member: Member;
    last_message: string | null;
    last_message_mine: boolean;
    last_message_at: string | null;
    unread_count: number;
};
type Message = {
    id: number;
    body: string;
    mine: boolean;
    read: boolean;
    created_at: string;
};
type Chat = {
    id: number;
    member: Member;
    can_reply: boolean;
    messages: Message[];
    minimized: boolean;
    draft: string;
    sending: boolean;
};

const OPEN_KEY = 'shita.dock.open';

const open = ref(false);
const conversations = ref<Summary[]>([]);
const unread = ref(0);
const chats = reactive<Chat[]>([]);
const bodies = new Map<number, HTMLElement>();
let known: Map<number, number> | null = null;
let timers: number[] = [];

function xsrf(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function call<T>(url: string, body?: unknown): Promise<T | null> {
    try {
        const response = await fetch(url, {
            method: body === undefined ? 'GET' : 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrf(),
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });

        return response.ok ? ((await response.json()) as T) : null;
    } catch {
        return null;
    }
}

const scrollDown = (id: number) =>
    nextTick(() => {
        const element = bodies.get(id);

        if (element) {
            element.scrollTop = element.scrollHeight;
        }
    });

async function refreshList(): Promise<void> {
    if (document.hidden) {
        return;
    }

    const data = await call<{ conversations: Summary[]; unread: number }>(
        messageRoutes.dock().url,
    );

    if (!data) {
        return;
    }

    // A conversation whose unread count grew received something new.
    if (known !== null) {
        for (const item of data.conversations) {
            const before = known.get(item.id) ?? 0;
            const shown = chats.some(
                (chat) => chat.id === item.id && !chat.minimized,
            );

            if (item.unread_count > before && !shown) {
                beep();
                toast(`Nouveau message de ${item.member.name}`, {
                    description: item.last_message ?? undefined,
                    action: {
                        label: 'Ouvrir',
                        onClick: () => openChat(item),
                    },
                });
            }
        }
    }

    known = new Map(data.conversations.map((c) => [c.id, c.unread_count]));
    conversations.value = data.conversations;

    if (data.unread !== unread.value) {
        unread.value = data.unread;
        // Keeps the badge of the navigation bar in step.
        router.reload({ only: ['counters'] });
    }
}

async function refreshChat(chat: Chat, initial = false): Promise<void> {
    if (document.hidden || (chat.minimized && !initial)) {
        return;
    }

    const data = await call<{
        member: Member;
        can_reply: boolean;
        messages: Message[];
    }>(messageRoutes.thread(chat.id).url);

    if (!data) {
        return;
    }

    const last = chat.messages[chat.messages.length - 1]?.id ?? 0;
    const incoming = data.messages.some((m) => m.id > last && !m.mine);
    const grew = data.messages.length !== chat.messages.length;

    chat.member = data.member;
    chat.can_reply = data.can_reply;
    chat.messages = data.messages;

    if (incoming && !initial) {
        beep();
    }

    if (grew || initial) {
        scrollDown(chat.id);
    }

    const summary = conversations.value.find((c) => c.id === chat.id);

    if (summary?.unread_count) {
        unread.value = Math.max(0, unread.value - summary.unread_count);
        summary.unread_count = 0;
        known?.set(chat.id, 0);
        router.reload({ only: ['counters'] });
    }
}

function openChat(summary: Summary): void {
    const existing = chats.find((chat) => chat.id === summary.id);

    if (existing) {
        existing.minimized = false;
        void refreshChat(existing, true);

        return;
    }

    // Two windows at most: the oldest one gives way.
    if (chats.length >= 2) {
        chats.shift();
    }

    const chat = reactive<Chat>({
        id: summary.id,
        member: summary.member,
        can_reply: true,
        messages: [],
        minimized: false,
        draft: '',
        sending: false,
    });

    chats.push(chat);
    void refreshChat(chat, true);
}

function closeChat(chat: Chat): void {
    chats.splice(chats.indexOf(chat), 1);
    bodies.delete(chat.id);
}

function toggleChat(chat: Chat): void {
    chat.minimized = !chat.minimized;

    if (!chat.minimized) {
        void refreshChat(chat, true);
    }
}

async function send(chat: Chat): Promise<void> {
    const body = chat.draft.trim();

    if (!body || chat.sending) {
        return;
    }

    chat.sending = true;
    const data = await call<{ messages: Message[] }>(
        messageRoutes.store(chat.id).url,
        { body },
    );
    chat.sending = false;

    if (!data) {
        toast.error('Le message n’a pas pu être envoyé.');

        return;
    }

    chat.draft = '';
    chat.messages = data.messages;
    scrollDown(chat.id);
    void refreshList();
}

function toggleList(): void {
    open.value = !open.value;
    localStorage.setItem(OPEN_KEY, open.value ? '1' : '0');
}

const isLastMine = (chat: Chat, index: number) =>
    chat.messages[index].mine && index === chat.messages.length - 1;

onMounted(() => {
    open.value = localStorage.getItem(OPEN_KEY) === '1';
    void refreshList();
    timers = [
        window.setInterval(refreshList, 7000),
        window.setInterval(
            () => chats.forEach((chat) => void refreshChat(chat)),
            4000,
        ),
    ];
});

onBeforeUnmount(() => timers.forEach((timer) => window.clearInterval(timer)));
</script>

<template>
    <div
        class="pointer-events-none fixed right-4 bottom-0 z-40 hidden items-end gap-3 lg:flex print:hidden"
        data-test="message-dock"
    >
        <section
            v-for="chat in chats"
            :key="chat.id"
            class="pointer-events-auto flex w-80 flex-col overflow-hidden rounded-t-xl border border-b-0 bg-card shadow-xl"
            :data-test="`dock-chat-${chat.id}`"
        >
            <header
                class="flex cursor-pointer items-center gap-2 border-b px-3 py-2"
                @click="toggleChat(chat)"
            >
                <MemberAvatar
                    :name="chat.member.name"
                    :src="chat.member.avatar"
                    size="sm"
                />
                <p class="min-w-0 flex-1 truncate text-sm font-semibold">
                    {{ chat.member.name }}
                </p>
                <button
                    type="button"
                    class="rounded-full p-1.5 text-muted-foreground hover:bg-muted"
                    :aria-label="chat.minimized ? 'Agrandir' : 'Réduire'"
                    @click.stop="toggleChat(chat)"
                >
                    <ChevronUp v-if="chat.minimized" class="size-4" />
                    <Minus v-else class="size-4" />
                </button>
                <Link
                    :href="messageRoutes.show(chat.id).url"
                    class="rounded-full p-1.5 text-muted-foreground hover:bg-muted"
                    aria-label="Ouvrir en grand"
                    @click.stop
                >
                    <Maximize2 class="size-4" />
                </Link>
                <button
                    type="button"
                    class="rounded-full p-1.5 text-muted-foreground hover:bg-muted"
                    aria-label="Fermer"
                    @click.stop="closeChat(chat)"
                >
                    <X class="size-4" />
                </button>
            </header>

            <template v-if="!chat.minimized">
                <div
                    :ref="
                        (element) =>
                            element &&
                            bodies.set(chat.id, element as HTMLElement)
                    "
                    class="h-80 space-y-1.5 overflow-y-auto bg-muted/30 px-3 py-3"
                >
                    <template
                        v-for="(message, index) in chat.messages"
                        :key="message.id"
                    >
                        <div
                            class="flex"
                            :class="
                                message.mine ? 'justify-end' : 'justify-start'
                            "
                        >
                            <div
                                class="max-w-[82%] rounded-2xl px-3 py-1.5 text-sm"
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
                                    class="mt-0.5 flex items-center justify-end gap-1 text-[10px] opacity-70"
                                >
                                    {{ clock(message.created_at) }}
                                    <template v-if="message.mine">
                                        <CheckCheck
                                            v-if="message.read"
                                            class="size-3"
                                        />
                                        <Check v-else class="size-3" />
                                    </template>
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="isLastMine(chat, index)"
                            class="pr-1 text-right text-[11px] text-muted-foreground"
                            data-test="dock-receipt"
                        >
                            {{ message.read ? 'Lu' : 'Envoyé' }}
                        </p>
                    </template>
                    <p
                        v-if="!chat.messages.length"
                        class="py-8 text-center text-xs text-muted-foreground"
                    >
                        Écrivez le premier message.
                    </p>
                </div>

                <form
                    v-if="chat.can_reply"
                    class="flex items-end gap-2 border-t p-2"
                    @submit.prevent="send(chat)"
                >
                    <textarea
                        v-model="chat.draft"
                        rows="1"
                        maxlength="5000"
                        placeholder="Écrire un message…"
                        aria-label="Message"
                        class="max-h-24 min-h-9 flex-1 resize-none rounded-2xl border bg-background px-3 py-2 text-sm outline-none focus:border-brand"
                        @keydown.enter.exact.prevent="send(chat)"
                    />
                    <button
                        type="submit"
                        class="grid size-9 shrink-0 place-items-center rounded-full bg-brand text-primary-foreground disabled:opacity-50"
                        :disabled="!chat.draft.trim() || chat.sending"
                        aria-label="Envoyer"
                    >
                        <SendHorizontal class="size-4" />
                    </button>
                </form>
                <p
                    v-else
                    class="border-t p-3 text-center text-xs text-muted-foreground"
                >
                    Vous ne pouvez écrire qu’aux membres de votre réseau.
                </p>
            </template>
        </section>

        <section
            class="pointer-events-auto w-72 overflow-hidden rounded-t-xl border border-b-0 bg-card shadow-xl"
        >
            <button
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2.5 text-left hover:bg-muted/50"
                :aria-expanded="open"
                data-test="dock-toggle"
                @click="toggleList"
            >
                <MemberAvatar :name="me.name" :src="me.avatar" size="sm" />
                <span class="flex-1 text-sm font-semibold">Messagerie</span>
                <span
                    v-if="unread"
                    class="min-w-5 rounded-full bg-red-600 px-1.5 text-center text-[11px] leading-5 font-semibold text-white"
                    data-test="dock-unread"
                >
                    {{ unread > 99 ? '99+' : unread }}
                </span>
                <ChevronDown v-if="open" class="size-4" />
                <ChevronUp v-else class="size-4" />
            </button>

            <div v-if="open" class="max-h-[26rem] overflow-y-auto border-t">
                <button
                    v-for="item in conversations"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center gap-2.5 px-3 py-2.5 text-left hover:bg-muted/60"
                    :data-test="`dock-conversation-${item.id}`"
                    @click="openChat(item)"
                >
                    <MemberAvatar
                        :name="item.member.name"
                        :src="item.member.avatar"
                        size="md"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-2">
                            <span
                                class="truncate text-sm"
                                :class="
                                    item.unread_count
                                        ? 'font-bold'
                                        : 'font-medium'
                                "
                            >
                                {{ item.member.name }}
                            </span>
                            <span
                                v-if="item.last_message_at"
                                class="shrink-0 text-[11px] text-muted-foreground"
                            >
                                {{ timeAgo(item.last_message_at) }}
                            </span>
                        </span>
                        <span
                            class="block truncate text-xs"
                            :class="
                                item.unread_count
                                    ? 'font-semibold text-foreground'
                                    : 'text-muted-foreground'
                            "
                        >
                            <template v-if="item.last_message_mine"
                                >Vous :
                            </template>
                            {{ item.last_message }}
                        </span>
                    </span>
                    <span
                        v-if="item.unread_count"
                        class="min-w-5 rounded-full bg-brand px-1.5 text-center text-[11px] leading-5 font-semibold text-primary-foreground"
                    >
                        {{ item.unread_count }}
                    </span>
                </button>
                <p
                    v-if="!conversations.length"
                    class="px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    Aucune conversation. Écrivez à un confrère depuis son
                    profil.
                </p>
                <Link
                    :href="messageRoutes.index().url"
                    class="block border-t px-3 py-2.5 text-center text-sm font-medium text-brand-ink hover:bg-muted/50"
                >
                    Ouvrir la messagerie
                </Link>
            </div>
        </section>
    </div>
</template>
