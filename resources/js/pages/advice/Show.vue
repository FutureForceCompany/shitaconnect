<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import routes from '@/routes/advice';
import members from '@/routes/members';
import type { AdviceItem, Member } from '@/types';

const props = defineProps<{
    advice: AdviceItem;
    isAuthor: boolean;
    threads: {
        colleague: Member;
        messages: {
            id: number;
            body: string;
            mine: boolean;
            author: string;
            created_at: string;
        }[];
    }[];
}>();

const form = useForm({ body: '', thread_user_id: null as number | null });

const send = (threadUserId: number | null) => {
    form.thread_user_id = threadUserId;
    form.post(routes.reply(props.advice.id).url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const toggle = () =>
    router.patch(
        routes.close(props.advice.id).url,
        {},
        { preserveScroll: true },
    );

const remove = () => {
    if (confirm('Supprimer cette demande et les avis reçus ?')) {
        router.delete(routes.destroy(props.advice.id).url);
    }
};
</script>

<template>
    <Head :title="advice.title" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Panel>
            <div class="flex items-start gap-3">
                <MemberAvatar
                    :name="advice.author.name"
                    :src="advice.author.avatar"
                />
                <div class="min-w-0 flex-1">
                    <h1 class="text-xl font-bold">{{ advice.title }}</h1>
                    <p class="text-sm text-muted-foreground">
                        <Link
                            :href="members.show(advice.author.id)"
                            class="font-medium hover:underline"
                        >
                            {{ advice.author.name }}
                        </Link>
                        · {{ timeAgo(advice.created_at) }} · adressée à :
                        {{
                            [
                                advice.profession ?? 'toutes professions',
                                advice.specialty,
                            ]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                    </p>
                    <Badge
                        v-if="advice.closed"
                        variant="secondary"
                        class="mt-1"
                    >
                        Demande close
                    </Badge>
                </div>
            </div>
            <p class="mt-4 text-[15px] leading-relaxed whitespace-pre-line">
                {{ advice.body }}
            </p>
            <div v-if="isAuthor" class="mt-4 flex gap-2 border-t pt-4">
                <Button variant="outline" size="sm" @click="toggle">
                    {{ advice.closed ? 'Rouvrir' : 'Clore la demande' }}
                </Button>
                <Button variant="ghost" size="sm" @click="remove">
                    Supprimer
                </Button>
            </div>
        </Panel>

        <p class="flex items-center gap-2 px-1 text-xs text-muted-foreground">
            <Lock class="size-3.5" />
            {{
                isAuthor
                    ? 'Chaque avis est une conversation privée entre vous et le confrère.'
                    : 'Votre avis n’est lu que par l’auteur de la demande.'
            }}
        </p>

        <Panel
            v-for="thread in threads"
            :key="thread.colleague.id"
            :title="
                isAuthor ? `Avis de ${thread.colleague.name}` : 'Votre avis'
            "
        >
            <ul class="space-y-3">
                <li
                    v-for="message in thread.messages"
                    :key="message.id"
                    class="rounded-lg px-3 py-2"
                    :class="message.mine ? 'bg-brand-soft' : 'bg-muted'"
                >
                    <p class="text-xs text-muted-foreground">
                        {{ message.mine ? 'Vous' : message.author }} ·
                        {{ timeAgo(message.created_at) }}
                    </p>
                    <p class="text-sm whitespace-pre-line">
                        {{ message.body }}
                    </p>
                </li>
            </ul>
            <form
                v-if="!advice.closed"
                class="mt-3 flex gap-2"
                @submit.prevent="send(isAuthor ? thread.colleague.id : null)"
            >
                <input
                    v-model="form.body"
                    required
                    maxlength="5000"
                    placeholder="Répondre…"
                    :aria-label="`Répondre à ${thread.colleague.name}`"
                    class="h-9 min-w-0 flex-1 rounded-full border border-input bg-transparent px-4 text-base outline-none focus-visible:border-ring md:text-sm"
                />
                <Button type="submit" size="sm" :disabled="form.processing">
                    Envoyer
                </Button>
            </form>
        </Panel>

        <Panel
            v-if="!isAuthor && !threads.length && !advice.closed"
            title="Donner mon avis"
        >
            <form class="grid gap-3" @submit.prevent="send(null)">
                <TextArea
                    v-model="form.body"
                    rows="5"
                    required
                    maxlength="5000"
                    aria-label="Votre avis"
                />
                <InputError :message="form.errors.body" />
                <div>
                    <Button type="submit" :disabled="form.processing">
                        Envoyer mon avis
                    </Button>
                </div>
            </form>
        </Panel>

        <p
            v-if="isAuthor && !threads.length"
            class="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground"
        >
            Aucun avis pour l’instant. Les confrères concernés ont été prévenus.
        </p>
    </div>
</template>
