<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    BadgeCheck,
    CalendarCheck,
    Clock,
    Globe,
    MapPin,
    Navigation,
    Pencil,
    Phone,
    Plus,
    Star,
} from '@lucide/vue';
import LocationMap from '@/components/connect/LocationMap.vue';
import JobRow from '@/components/connect/JobRow.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import PostCard from '@/components/connect/PostCard.vue';
import PostComposer from '@/components/connect/PostComposer.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dayDate } from '@/lib/format';
import jobRoutes from '@/routes/jobs';
import routes from '@/routes/organizations';
import adminRoutes from '@/routes/organizations/admins';
import type { Job, Member, Option, Organization, Post } from '@/types';

const props = defineProps<{
    organization: Organization & {
        address: string | null;
        website: string | null;
        phone: string | null;
        description: string | null;
        opening_hours: string | null;
        latitude: number | null;
        longitude: number | null;
        maps_url: string | null;
        on_duty_until: string | null;
        booking_url: string | null;
        google: { rating: number; reviews: number } | null;
    };
    isAdmin: boolean;
    admins: Member[] | null;
    candidates: Option[] | null;
    isFollowing: boolean;
    posts: Post[];
    jobs: Job[];
}>();

const follow = () =>
    router.post(
        routes.follow(props.organization.slug).url,
        {},
        { preserveScroll: true },
    );

const adminForm = useForm({ user_id: '' });

const addAdmin = () =>
    adminForm.post(adminRoutes.store(props.organization.slug).url, {
        preserveScroll: true,
        onSuccess: () => adminForm.reset(),
    });

const removeAdmin = (member: Member) => {
    if (confirm(`Retirer ${member.name} des administrateurs de la page ?`)) {
        router.delete(
            adminRoutes.destroy([props.organization.slug, member.id]).url,
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <Head :title="organization.name" />

    <div class="mx-auto max-w-3xl space-y-4">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div class="h-20 bg-brand sm:h-28" />
            <div class="px-4 pb-5 sm:px-6">
                <MemberAvatar
                    :name="organization.name"
                    :src="organization.logo"
                    size="xl"
                    square
                    class="-mt-12 ring-4 ring-card"
                />
                <div
                    class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold">
                            {{ organization.name }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ organization.type }} ·
                            {{ organization.followers_count ?? 0 }} abonné{{
                                (organization.followers_count ?? 0) > 1
                                    ? 's'
                                    : ''
                            }}
                        </p>
                        <p
                            v-if="organization.status === 'approved'"
                            class="mt-1 flex items-center gap-1 text-sm font-medium text-brand-ink"
                        >
                            <BadgeCheck class="size-4 shrink-0" />
                            Page vérifiée par l’équipe Shita
                        </p>
                        <a
                            v-if="organization.google"
                            :href="organization.maps_url ?? undefined"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1 flex items-center gap-1 text-sm hover:underline"
                            data-test="google-rating"
                        >
                            <Star class="size-4 fill-brand text-brand" />
                            <span class="font-semibold">
                                {{
                                    organization.google.rating.toLocaleString(
                                        'fr-FR',
                                        { minimumFractionDigits: 1 },
                                    )
                                }}
                            </span>
                            <span class="text-muted-foreground">
                                · {{ organization.google.reviews }} avis sur
                                Google
                            </span>
                        </a>
                        <Badge
                            v-if="organization.on_duty_until"
                            class="mt-2"
                            data-test="on-duty"
                        >
                            De garde jusqu’au
                            {{ dayDate(organization.on_duty_until) }}
                        </Badge>
                        <Badge
                            v-if="organization.status !== 'approved'"
                            variant="secondary"
                            class="mt-2"
                        >
                            {{
                                organization.status === 'pending'
                                    ? 'En attente de validation — visible de vous seul'
                                    : 'Page refusée'
                            }}
                        </Badge>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <Button
                            v-if="organization.status === 'approved'"
                            :variant="isFollowing ? 'outline' : 'default'"
                            @click="follow"
                        >
                            {{ isFollowing ? 'Abonné' : 'Suivre' }}
                        </Button>
                        <Button v-if="organization.booking_url" as-child>
                            <a
                                :href="organization.booking_url"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <CalendarCheck class="size-4" /> Prendre
                                rendez-vous
                            </a>
                        </Button>
                        <Button
                            v-if="organization.phone"
                            variant="outline"
                            as-child
                        >
                            <a :href="`tel:${organization.phone}`">
                                <Phone class="size-4" /> Appeler
                            </a>
                        </Button>
                        <Button
                            v-if="organization.maps_url"
                            variant="outline"
                            as-child
                        >
                            <a
                                :href="organization.maps_url"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Navigation class="size-4" /> Itinéraire
                            </a>
                        </Button>
                        <Button v-if="isAdmin" variant="outline" as-child>
                            <Link :href="routes.edit(organization.slug)">
                                <Pencil class="size-4" /> Modifier
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <Panel title="À propos">
            <p
                v-if="organization.description"
                class="text-[15px] leading-relaxed whitespace-pre-line"
            >
                {{ organization.description }}
            </p>
            <ul class="mt-3 space-y-1.5 text-sm text-muted-foreground">
                <li
                    v-if="organization.address || organization.city"
                    class="flex items-center gap-2"
                >
                    <MapPin class="size-4 shrink-0" />
                    {{
                        [organization.address, organization.city]
                            .filter(Boolean)
                            .join(', ')
                    }}
                </li>
                <li
                    v-if="organization.opening_hours"
                    class="flex items-start gap-2"
                >
                    <Clock class="mt-0.5 size-4 shrink-0" />
                    <span class="whitespace-pre-line">{{
                        organization.opening_hours
                    }}</span>
                </li>
                <li v-if="organization.phone" class="flex items-center gap-2">
                    <Phone class="size-4 shrink-0" />
                    <a :href="`tel:${organization.phone}`">
                        {{ organization.phone }}
                    </a>
                </li>
                <li v-if="organization.website" class="flex items-center gap-2">
                    <Globe class="size-4 shrink-0" />
                    <a
                        :href="organization.website"
                        target="_blank"
                        rel="noopener noreferrer nofollow"
                        class="truncate text-brand-ink hover:underline"
                    >
                        {{ organization.website }}
                    </a>
                </li>
            </ul>
            <LocationMap
                v-if="organization.latitude !== null"
                :latitude="organization.latitude"
                :longitude="organization.longitude"
                class="mt-4"
            />
            <p
                v-else-if="isAdmin"
                class="mt-4 rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
            >
                Placez votre établissement sur la carte depuis « Modifier » pour
                que vos confrères le situent.
            </p>
        </Panel>

        <Panel v-if="jobs.length || isAdmin" title="Offres en cours">
            <template #actions>
                <Button
                    v-if="isAdmin && organization.status === 'approved'"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="jobRoutes.create()">
                        <Plus class="size-4" /> Publier une offre
                    </Link>
                </Button>
            </template>
            <ul v-if="jobs.length" class="divide-y">
                <li v-for="job in jobs" :key="job.id" class="py-3 first:pt-0">
                    <JobRow :job="job" :show-organization="false" />
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Aucune offre ouverte.
            </p>
        </Panel>

        <Panel v-if="admins" title="Administrateurs de la page">
            <ul class="space-y-4">
                <li v-for="member in admins" :key="member.id">
                    <MemberRow :member="member">
                        <Button
                            v-if="admins.length > 1"
                            size="sm"
                            variant="ghost"
                            @click="removeAdmin(member)"
                        >
                            Retirer
                        </Button>
                    </MemberRow>
                </li>
            </ul>
            <form
                v-if="candidates?.length"
                class="mt-4 flex gap-2 border-t pt-4"
                @submit.prevent="addAdmin"
            >
                <NativeSelect
                    v-model="adminForm.user_id"
                    :options="candidates"
                    placeholder="Ajouter une de vos relations…"
                    aria-label="Nouvel administrateur"
                    required
                />
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="adminForm.processing"
                >
                    Ajouter
                </Button>
            </form>
            <p v-else class="mt-4 border-t pt-4 text-sm text-muted-foreground">
                Pour ajouter un administrateur, il doit d’abord faire partie de
                vos relations.
            </p>
            <InputError :message="adminForm.errors.user_id" class="mt-2" />
        </Panel>

        <PostComposer
            v-if="isAdmin && organization.status === 'approved'"
            :organization-id="organization.id"
        />

        <h2 v-if="posts.length" class="px-1 pt-2 text-base font-semibold">
            Publications
        </h2>
        <PostCard v-for="post in posts" :key="post.id" :post="post" />
    </div>
</template>
