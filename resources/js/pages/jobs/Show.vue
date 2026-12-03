<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Bookmark, CircleCheck } from '@lucide/vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { longDate, timeAgo } from '@/lib/format';
import routes from '@/routes/jobs';
import organizations from '@/routes/organizations';
import saved from '@/routes/saved';
import type { Job, Member } from '@/types';

const props = defineProps<{
    job: Job;
    isAdmin: boolean;
    isSaved: boolean;
    hasApplied: boolean;
    applications:
        | {
              id: number;
              message: string | null;
              created_at: string;
              applicant: Member;
          }[]
        | null;
}>();

const form = useForm({ message: '' });

const apply = () =>
    form.post(routes.apply(props.job.id).url, { preserveScroll: true });

const close = () => {
    if (confirm('Clôturer cette offre ?')) {
        router.patch(routes.close(props.job.id).url);
    }
};

const toggleSaved = () =>
    router.post(
        saved.toggle().url,
        { item_type: 'job', item_id: props.job.id },
        { preserveScroll: true },
    );

const reopen = () => router.patch(routes.reopen(props.job.id).url);

const withdraw = () => {
    if (confirm('Retirer votre candidature ?')) {
        router.delete(routes.withdraw(props.job.id).url, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head :title="job.title" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Link
            :href="routes.index()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:underline"
        >
            <ArrowLeft class="size-4" /> Toutes les offres
        </Link>

        <Panel>
            <div class="flex items-start gap-4">
                <MemberAvatar
                    :name="job.organization.name"
                    :src="job.organization.logo"
                    size="lg"
                    square
                />
                <div class="min-w-0 flex-1">
                    <h1 class="text-xl font-bold">{{ job.title }}</h1>
                    <Link
                        :href="organizations.show(job.organization.slug)"
                        class="text-brand-ink hover:underline"
                    >
                        {{ job.organization.name }}
                    </Link>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <Badge variant="secondary">
                            {{ job.contract_type }}
                        </Badge>
                        <Badge v-if="job.profession" variant="outline">
                            {{ job.profession }}
                        </Badge>
                        <Badge v-if="job.city" variant="outline">
                            {{ job.city }}
                        </Badge>
                        <Badge v-if="!job.is_open" variant="destructive">
                            Clôturée
                        </Badge>
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        Publiée {{ timeAgo(job.created_at) }}
                        <template v-if="job.closes_on">
                            · candidatures jusqu’au
                            {{ longDate(job.closes_on) }}
                        </template>
                    </p>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    :aria-pressed="isSaved"
                    @click="toggleSaved"
                >
                    <Bookmark
                        class="size-4"
                        :class="isSaved ? 'fill-current' : ''"
                    />
                    <span class="hidden sm:inline">
                        {{ isSaved ? 'Enregistrée' : 'Enregistrer' }}
                    </span>
                </Button>
            </div>

            <p
                class="mt-5 border-t pt-5 text-[15px] leading-relaxed whitespace-pre-line"
            >
                {{ job.description }}
            </p>

            <div v-if="isAdmin" class="mt-5 flex flex-wrap gap-2 border-t pt-4">
                <Button variant="outline" as-child>
                    <Link :href="routes.edit(job.id)">Modifier</Link>
                </Button>
                <Button v-if="job.is_open" variant="outline" @click="close">
                    Clôturer l’offre
                </Button>
                <Button v-else variant="outline" @click="reopen">
                    Rouvrir l’offre
                </Button>
            </div>
        </Panel>

        <Panel v-if="!isAdmin" title="Postuler">
            <div v-if="hasApplied" class="flex flex-wrap items-center gap-3">
                <p class="flex items-center gap-2 text-sm font-medium">
                    <CircleCheck class="size-5 text-green-600" />
                    Votre candidature a été transmise à l’organisme.
                </p>
                <Button
                    size="sm"
                    variant="ghost"
                    class="ml-auto"
                    @click="withdraw"
                >
                    Retirer ma candidature
                </Button>
            </div>
            <p v-else-if="!job.is_open" class="text-sm text-muted-foreground">
                Cette offre n’accepte plus de candidatures.
            </p>
            <form v-else class="grid gap-3" @submit.prevent="apply">
                <div class="grid gap-2">
                    <Label for="message">Message (facultatif)</Label>
                    <TextArea
                        id="message"
                        v-model="form.message"
                        rows="4"
                        placeholder="Présentez-vous en quelques lignes. Votre profil sera joint à la candidature."
                    />
                    <InputError :message="form.errors.message" />
                </div>
                <div>
                    <Button type="submit" :disabled="form.processing">
                        Envoyer ma candidature
                    </Button>
                </div>
            </form>
        </Panel>

        <Panel
            v-if="applications"
            :title="`Candidatures reçues (${applications.length})`"
        >
            <ul v-if="applications.length" class="space-y-5">
                <li v-for="application in applications" :key="application.id">
                    <MemberRow :member="application.applicant">
                        <span class="text-xs text-muted-foreground">
                            {{ timeAgo(application.created_at) }}
                        </span>
                    </MemberRow>
                    <p
                        v-if="application.message"
                        class="mt-2 rounded-lg bg-muted p-3 text-sm whitespace-pre-line"
                    >
                        {{ application.message }}
                    </p>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Aucune candidature pour l’instant.
            </p>
        </Panel>
    </div>
</template>
