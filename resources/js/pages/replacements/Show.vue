<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarRange, MapPin } from '@lucide/vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dayDate } from '@/lib/format';
import members from '@/routes/members';
import routes from '@/routes/replacements';
import type { Member, ReplacementItem } from '@/types';

const props = defineProps<{
    replacement: ReplacementItem;
    isAuthor: boolean;
    applied: boolean;
    candidates: { member: Member; message: string | null }[] | null;
}>();

const form = useForm({ message: '' });

const apply = () =>
    form.post(routes.apply(props.replacement.id).url, {
        preserveScroll: true,
    });

const fill = () =>
    router.patch(
        routes.fill(props.replacement.id).url,
        {},
        { preserveScroll: true },
    );

const remove = () => {
    if (confirm('Supprimer cette annonce ?')) {
        router.delete(routes.destroy(props.replacement.id).url);
    }
};
</script>

<template>
    <Head :title="`${replacement.kind} à ${replacement.city}`" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Panel>
            <h1 class="text-xl font-bold">
                {{ replacement.kind }} ·
                {{
                    [replacement.profession, replacement.specialty]
                        .filter(Boolean)
                        .join(' · ')
                }}
            </h1>
            <ul class="mt-2 space-y-1 text-sm">
                <li class="flex items-center gap-2">
                    <CalendarRange class="size-4 text-muted-foreground" />
                    Du {{ dayDate(replacement.starts_on) }} au
                    {{ dayDate(replacement.ends_on) }}
                </li>
                <li class="flex items-center gap-2">
                    <MapPin class="size-4 text-muted-foreground" />
                    {{ replacement.city }}
                </li>
            </ul>
            <Badge v-if="replacement.filled" variant="secondary" class="mt-2">
                Pourvu
            </Badge>
            <Badge
                v-else-if="!replacement.open"
                variant="secondary"
                class="mt-2"
            >
                Terminé
            </Badge>
            <p
                v-if="replacement.details"
                class="mt-4 text-[15px] leading-relaxed whitespace-pre-line"
            >
                {{ replacement.details }}
            </p>
            <p class="mt-4 border-t pt-3 text-sm text-muted-foreground">
                Publié par
                <Link
                    :href="members.show(replacement.author.id)"
                    class="font-medium text-foreground hover:underline"
                >
                    {{ replacement.author.name }}
                </Link>
            </p>
            <div v-if="isAuthor" class="mt-3 flex gap-2">
                <Button variant="outline" size="sm" @click="fill">
                    {{
                        replacement.filled ? 'Rouvrir' : 'Marquer comme pourvu'
                    }}
                </Button>
                <Button variant="ghost" size="sm" @click="remove">
                    Supprimer
                </Button>
            </div>
        </Panel>

        <Panel v-if="!isAuthor" title="Me proposer">
            <p v-if="applied" class="text-sm">
                Votre proposition a été transmise.
                {{ replacement.author.name }} vous contactera depuis votre
                profil.
            </p>
            <form class="grid gap-3" @submit.prevent="apply">
                <TextArea
                    v-if="!applied && replacement.open"
                    v-model="form.message"
                    rows="3"
                    maxlength="1000"
                    placeholder="Un mot pour vous présenter (facultatif)"
                    aria-label="Message"
                />
                <div v-if="applied || replacement.open">
                    <Button
                        type="submit"
                        :variant="applied ? 'outline' : 'default'"
                        :disabled="form.processing"
                    >
                        {{
                            applied
                                ? 'Retirer ma proposition'
                                : 'Je suis disponible'
                        }}
                    </Button>
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    Cette annonce n’est plus ouverte.
                </p>
            </form>
        </Panel>

        <Panel
            v-if="candidates"
            :title="`Confrères disponibles (${candidates.length})`"
        >
            <ul v-if="candidates.length" class="space-y-4">
                <li v-for="item in candidates" :key="item.member.id">
                    <MemberRow :member="item.member" />
                    <p
                        v-if="item.message"
                        class="mt-2 ml-14 rounded-lg bg-muted px-3 py-2 text-sm whitespace-pre-line"
                    >
                        {{ item.message }}
                    </p>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Personne ne s’est encore proposé.
            </p>
        </Panel>
    </div>
</template>
