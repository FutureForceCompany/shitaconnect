<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    CircleCheck,
    MapPin,
    Pencil,
    Video,
} from '@lucide/vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { clock, eventDate } from '@/lib/format';
import routes from '@/routes/events';
import groups from '@/routes/groups';
import members from '@/routes/members';
import organizations from '@/routes/organizations';
import type { EventItem, Member } from '@/types';

const props = defineProps<{
    event: EventItem & { url: string | null };
    isAttending: boolean;
    canManage: boolean;
    attendees: (Member & { attended: boolean | null })[];
    hasCertificate: boolean;
    canMarkAttendance: boolean;
}>();

const markAttendance = (memberId: number) =>
    router.patch(
        routes.attendance([props.event.id, memberId]).url,
        {},
        { preserveScroll: true },
    );

const attend = () =>
    router.post(
        routes.attend(props.event.id).url,
        {},
        { preserveScroll: true },
    );

const cancel = () => {
    if (
        confirm(
            'Annuler cet événement ? Les participants seront prévenus et l’annulation est définitive.',
        )
    ) {
        router.patch(routes.cancel(props.event.id).url);
    }
};
</script>

<template>
    <Head :title="event.title" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Link
            :href="routes.index()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:underline"
        >
            <ArrowLeft class="size-4" /> Tous les événements
        </Link>

        <Panel>
            <div class="flex flex-wrap items-center gap-1.5">
                <Badge v-if="event.cancelled" variant="destructive">
                    Annulé
                </Badge>
                <Badge v-else-if="event.past" variant="secondary"
                    >Terminé</Badge
                >
                <Badge variant="outline">
                    {{ event.format === 'online' ? 'En ligne' : 'Présentiel' }}
                </Badge>
                <Badge v-if="event.group" variant="outline">
                    <Link :href="groups.show(event.group.slug)">
                        Réservé au groupe {{ event.group.name }}
                    </Link>
                </Badge>
            </div>
            <h1 class="mt-2 text-2xl font-bold">{{ event.title }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Organisé par
                <Link
                    v-if="event.organization"
                    :href="organizations.show(event.organization.slug)"
                    class="font-medium text-brand-ink hover:underline"
                >
                    {{ event.organization.name }}
                </Link>
                <Link
                    v-else
                    :href="members.show(event.organizer.id)"
                    class="font-medium text-brand-ink hover:underline"
                >
                    {{ event.organizer.name }}
                </Link>
            </p>

            <ul class="mt-4 space-y-2 text-sm">
                <li class="flex items-start gap-2">
                    <CalendarDays class="mt-0.5 size-4 shrink-0" />
                    <span>
                        {{ eventDate(event.starts_at) }}
                        <template v-if="event.ends_at">
                            →
                            {{
                                new Date(event.ends_at).toDateString() ===
                                new Date(event.starts_at).toDateString()
                                    ? clock(event.ends_at)
                                    : eventDate(event.ends_at)
                            }}
                        </template>
                    </span>
                </li>
                <li
                    v-if="event.format === 'in_person'"
                    class="flex items-start gap-2"
                >
                    <MapPin class="mt-0.5 size-4 shrink-0" />
                    {{
                        [event.location, event.city].filter(Boolean).join(', ')
                    }}
                </li>
                <li v-else class="flex items-start gap-2">
                    <Video class="mt-0.5 size-4 shrink-0" />
                    <a
                        v-if="event.url && (isAttending || canManage)"
                        :href="event.url"
                        target="_blank"
                        rel="noopener noreferrer nofollow"
                        class="truncate text-brand-ink hover:underline"
                    >
                        {{ event.url }}
                    </a>
                    <span v-else>
                        Le lien de connexion s’affiche une fois inscrit.
                    </span>
                </li>
            </ul>

            <div
                v-if="!event.cancelled"
                class="mt-5 flex flex-wrap items-center gap-2 border-t pt-4"
            >
                <template v-if="!event.past">
                    <Button
                        :variant="isAttending ? 'outline' : 'default'"
                        :aria-pressed="isAttending"
                        @click="attend"
                    >
                        <CircleCheck v-if="isAttending" class="size-4" />
                        {{ isAttending ? 'Je participe' : 'Participer' }}
                    </Button>
                </template>
                <template v-if="canManage">
                    <Button variant="outline" as-child>
                        <Link :href="routes.edit(event.id)">
                            <Pencil class="size-4" /> Modifier
                        </Link>
                    </Button>
                    <Button variant="ghost" @click="cancel">
                        Annuler l’événement
                    </Button>
                </template>
            </div>

            <p
                class="mt-5 border-t pt-5 text-[15px] leading-relaxed whitespace-pre-line"
            >
                {{ event.description }}
            </p>
        </Panel>

        <Panel
            v-if="event.training_hours !== null"
            title="Formation"
            data-test="training"
        >
            <p class="text-sm">
                Cette session compte
                <span class="font-semibold">
                    {{ event.training_hours.toLocaleString('fr-FR') }}
                    heure{{ event.training_hours > 1 ? 's' : '' }}
                </span>
                de formation. Une attestation est délivrée aux participants dont
                l’organisateur confirme la présence.
            </p>
            <Button v-if="hasCertificate" class="mt-3" as-child>
                <Link :href="routes.certificate(event.id)">
                    Voir mon attestation
                </Link>
            </Button>
        </Panel>

        <Panel :title="`Participants (${event.attendees_count})`">
            <p
                v-if="canMarkAttendance"
                class="mb-4 text-sm text-muted-foreground"
            >
                Confirmez la présence de chaque participant<template
                    v-if="event.training_hours !== null"
                >
                    pour lui délivrer son attestation</template
                >.
            </p>
            <ul v-if="attendees.length" class="space-y-4">
                <li v-for="member in attendees" :key="member.id">
                    <MemberRow :member="member">
                        <Button
                            v-if="canMarkAttendance"
                            size="sm"
                            :variant="member.attended ? 'default' : 'outline'"
                            :aria-pressed="!!member.attended"
                            @click="markAttendance(member.id)"
                        >
                            {{
                                member.attended ? 'Présent' : 'Marquer présent'
                            }}
                        </Button>
                    </MemberRow>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Soyez le premier à vous inscrire.
            </p>
        </Panel>
    </div>
</template>
