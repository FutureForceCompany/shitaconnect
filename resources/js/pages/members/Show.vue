<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ReportDialog from '@/components/connect/ReportDialog.vue';
import {
    Award,
    BadgeCheck,
    QrCode,
    BriefcaseBusiness,
    Building2,
    GraduationCap,
    MapPin,
    MessageSquare,
    Pencil,
    UserCheck,
    UserPlus,
} from '@lucide/vue';
import ShareButton from '@/components/connect/ShareButton.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import PostCard from '@/components/connect/PostCard.vue';
import { Button } from '@/components/ui/button';
import { monthYear } from '@/lib/format';
import blocks from '@/routes/blocks';
import connections from '@/routes/connections';
import me from '@/routes/me';
import members from '@/routes/members';
import messages from '@/routes/messages';
import skillRoutes from '@/routes/skills';
import CompletionMeter from '@/components/connect/CompletionMeter.vue';
import organizationRoutes from '@/routes/organizations';
import type {
    Education,
    Experience,
    Member,
    Organization,
    Post,
    ProfileCompletion,
} from '@/types';

const props = defineProps<{
    member: Member & {
        cover: string | null;
        bio: string | null;
        member_since: string | null;
        verified_since: string | null;
        connections_count: number;
        mutual_count: number;
    };
    skills: {
        id: number;
        name: string;
        endorsements: number;
        endorsed: boolean;
    }[];
    canEndorse: boolean;
    profileViews: number | null;
    experiences: Experience[];
    educations: Education[];
    posts: Post[];
    isSelf: boolean;
    canBlock: boolean;
    completion: ProfileCompletion | null;
    pages: Organization[];
    trainings: { id: number; title: string; date: string; hours: number }[];
    connection: {
        id: number;
        status: 'pending' | 'accepted';
        sent_by_viewer: boolean;
    } | null;
}>();

const invite = () =>
    router.post(
        connections.store(props.member.id).url,
        {},
        { preserveScroll: true },
    );

const accept = () =>
    router.patch(
        connections.accept(props.connection!.id).url,
        {},
        { preserveScroll: true },
    );

const remove = (question: string) => {
    if (confirm(question)) {
        router.delete(connections.destroy(props.connection!.id).url, {
            preserveScroll: true,
        });
    }
};

const reporting = ref(false);

const block = () => {
    if (
        confirm(
            `Bloquer ${props.member.name} ? Vous ne verrez plus ses publications et ce membre ne pourra plus vous contacter. Votre relation sera retirée.`,
        )
    ) {
        router.post(blocks.store(props.member.id).url);
    }
};

const endorse = (id: number) =>
    router.post(skillRoutes.endorse(id).url, {}, { preserveScroll: true });

const message = () => router.post(messages.start(props.member.id).url);
</script>

<template>
    <Head :title="member.name" />

    <div class="mx-auto max-w-3xl space-y-4">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div
                class="h-24 bg-brand bg-cover bg-center sm:h-40"
                :style="
                    member.cover
                        ? { backgroundImage: `url('${member.cover}')` }
                        : undefined
                "
                data-test="cover"
            />
            <div class="px-4 pb-5 sm:px-6">
                <MemberAvatar
                    :name="member.name"
                    :src="member.avatar"
                    size="xl"
                    class="-mt-14 ring-4 ring-card"
                />
                <div
                    class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold">{{ member.name }}</h1>
                        <p
                            v-if="member.verified_since"
                            class="flex items-center gap-1 text-sm font-medium text-brand-ink"
                            data-test="verified"
                            title="Statut professionnel et numéro d’inscription contrôlés par l’équipe Shita"
                        >
                            <BadgeCheck class="size-4 shrink-0" />
                            Professionnel de santé vérifié · depuis
                            {{ monthYear(member.verified_since) }}
                        </p>
                        <p
                            v-if="member.availability"
                            class="my-1 inline-block rounded-full bg-brand-soft px-3 py-0.5 text-sm font-medium"
                        >
                            {{ member.availability }}
                        </p>
                        <p v-if="member.headline" class="text-[15px]">
                            {{ member.headline }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{
                                [member.profession, member.specialty]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p
                            class="mt-1 flex flex-wrap items-center gap-x-3 text-sm text-muted-foreground"
                        >
                            <span
                                v-if="member.city"
                                class="inline-flex items-center gap-1"
                            >
                                <MapPin class="size-3.5" /> {{ member.city }}
                            </span>
                            <span>
                                {{ member.connections_count }} relation{{
                                    member.connections_count > 1 ? 's' : ''
                                }}
                            </span>
                            <span v-if="member.mutual_count">
                                {{ member.mutual_count }} en commun
                            </span>
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <ShareButton
                            :url="members.show(member.id).url"
                            :text="
                                isSelf
                                    ? `Retrouvez-moi sur ShitaConnect, le réseau des professionnels de santé :`
                                    : `Le profil de ${member.name} sur ShitaConnect :`
                            "
                        />
                        <Button v-if="isSelf" variant="outline" as-child>
                            <Link :href="me.edit()">
                                <Pencil class="size-4" /> Modifier le profil
                            </Link>
                        </Button>
                        <Button v-if="isSelf" variant="outline" as-child>
                            <Link :href="me.card()">
                                <QrCode class="size-4" /> Ma carte
                            </Link>
                        </Button>
                        <template v-else-if="!connection">
                            <Button @click="invite">
                                <UserPlus class="size-4" /> Se connecter
                            </Button>
                        </template>
                        <template v-else-if="connection.status === 'accepted'">
                            <Button @click="message">
                                <MessageSquare class="size-4" /> Message
                            </Button>
                            <Button
                                variant="outline"
                                @click="
                                    remove(
                                        'Retirer ce membre de votre réseau ?',
                                    )
                                "
                            >
                                <UserCheck class="size-4" /> Relation
                            </Button>
                        </template>
                        <template v-else-if="connection.sent_by_viewer">
                            <Button
                                variant="outline"
                                @click="remove('Annuler votre invitation ?')"
                            >
                                Invitation envoyée
                            </Button>
                        </template>
                        <template v-else>
                            <Button @click="accept">Accepter</Button>
                            <Button
                                variant="outline"
                                @click="remove('Refuser cette invitation ?')"
                            >
                                Refuser
                            </Button>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <ReportDialog
            v-if="!isSelf"
            v-model:open="reporting"
            target-type="member"
            :target-id="member.id"
        />

        <Link
            v-if="isSelf"
            :href="me.views()"
            class="flex items-center justify-between rounded-xl border bg-card px-4 py-3 text-sm shadow-xs hover:bg-muted"
        >
            <span>
                <span class="font-semibold">{{ profileViews }}</span>
                {{
                    (profileViews ?? 0) > 1
                        ? 'confrères ont consulté'
                        : 'confrère a consulté'
                }}
                votre profil ces 90 derniers jours
            </span>
            <span class="text-brand-ink">Voir</span>
        </Link>

        <Link
            v-if="completion && completion.percent < 100"
            :href="me.edit()"
            class="block rounded-xl border bg-card px-4 py-3 shadow-xs hover:bg-muted"
        >
            <span class="flex justify-between text-sm">
                <span class="font-semibold">
                    Votre profil est complété à {{ completion.percent }} %
                </span>
                <span class="text-brand-ink">Compléter</span>
            </span>
            <CompletionMeter :percent="completion.percent" class="mt-2" />
            <span class="mt-2 block text-xs text-muted-foreground">
                Prochaine étape : {{ completion.next }}
            </span>
        </Link>

        <Panel v-if="pages.length" title="Lieux d’exercice et pages">
            <ul class="space-y-3">
                <li v-for="page in pages" :key="page.id">
                    <Link
                        :href="organizationRoutes.show(page.slug)"
                        class="flex items-center gap-3 hover:underline"
                    >
                        <MemberAvatar
                            :name="page.name"
                            :src="page.logo"
                            size="sm"
                            square
                        />
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold">
                                {{ page.name }}
                            </span>
                            <span
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Building2 class="size-3" />
                                {{
                                    [page.type, page.city]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
        </Panel>

        <Panel v-if="member.bio" title="À propos">
            <p class="text-[15px] leading-relaxed whitespace-pre-line">
                {{ member.bio }}
            </p>
        </Panel>

        <Panel v-if="skills.length" title="Compétences">
            <ul class="divide-y">
                <li
                    v-for="skill in skills"
                    :key="skill.id"
                    class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ skill.name }}</p>
                        <p
                            v-if="skill.endorsements"
                            class="text-xs text-muted-foreground"
                        >
                            Recommandée par {{ skill.endorsements }}
                            {{
                                skill.endorsements > 1
                                    ? 'confrères'
                                    : 'confrère'
                            }}
                        </p>
                    </div>
                    <Button
                        v-if="canEndorse"
                        size="sm"
                        :variant="skill.endorsed ? 'secondary' : 'outline'"
                        :aria-pressed="skill.endorsed"
                        @click="endorse(skill.id)"
                    >
                        {{ skill.endorsed ? 'Recommandée' : 'Recommander' }}
                    </Button>
                </li>
            </ul>
        </Panel>

        <Panel v-if="experiences.length" title="Expérience">
            <ul class="space-y-4">
                <li
                    v-for="experience in experiences"
                    :key="experience.id"
                    class="flex gap-3"
                >
                    <BriefcaseBusiness
                        class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                    />
                    <div>
                        <p class="font-semibold">{{ experience.title }}</p>
                        <p class="text-sm">
                            {{
                                [experience.organization_name, experience.city]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ monthYear(experience.started_on) }} –
                            {{
                                experience.ended_on
                                    ? monthYear(experience.ended_on)
                                    : 'aujourd’hui'
                            }}
                        </p>
                        <p
                            v-if="experience.description"
                            class="mt-1 text-sm whitespace-pre-line"
                        >
                            {{ experience.description }}
                        </p>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel v-if="educations.length" title="Formation">
            <ul class="space-y-4">
                <li
                    v-for="education in educations"
                    :key="education.id"
                    class="flex gap-3"
                >
                    <GraduationCap
                        class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                    />
                    <div>
                        <p class="font-semibold">{{ education.school }}</p>
                        <p class="text-sm">
                            {{
                                [education.degree, education.field]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p
                            v-if="education.start_year || education.end_year"
                            class="text-sm text-muted-foreground"
                        >
                            {{
                                [education.start_year, education.end_year]
                                    .filter(Boolean)
                                    .join(' – ')
                            }}
                        </p>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel v-if="trainings.length" title="Formations suivies">
            <template #actions>
                <span class="text-sm text-muted-foreground">
                    {{
                        trainings
                            .reduce((sum, item) => sum + item.hours, 0)
                            .toLocaleString('fr-FR')
                    }}
                    h au total
                </span>
            </template>
            <ul class="space-y-3">
                <li
                    v-for="training in trainings"
                    :key="training.id"
                    class="flex gap-3"
                >
                    <Award class="mt-0.5 size-5 shrink-0 text-brand-ink" />
                    <div>
                        <p class="text-sm font-semibold">
                            {{ training.title }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ monthYear(training.date) }} ·
                            {{ training.hours.toLocaleString('fr-FR') }} h ·
                            présence confirmée par l’organisateur
                        </p>
                    </div>
                </li>
            </ul>
        </Panel>

        <p v-if="!isSelf" class="px-1 text-right">
            <button
                type="button"
                class="text-xs text-muted-foreground hover:underline"
                @click="reporting = true"
            >
                Signaler ce profil
            </button>
            <template v-if="canBlock">
                <span class="text-xs text-muted-foreground"> · </span>
                <button
                    type="button"
                    class="text-xs text-muted-foreground hover:underline"
                    @click="block"
                >
                    Bloquer ce membre
                </button>
            </template>
        </p>

        <h2 v-if="posts.length" class="px-1 pt-2 text-base font-semibold">
            Publications récentes
        </h2>
        <PostCard v-for="post in posts" :key="post.id" :post="post" />
    </div>
</template>
