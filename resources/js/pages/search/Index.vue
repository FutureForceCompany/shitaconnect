<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { reactive } from 'vue';
import JobRow from '@/components/connect/JobRow.vue';
import PostCard from '@/components/connect/PostCard.vue';
import EventRow from '@/components/connect/EventRow.vue';
import GroupRow from '@/components/connect/GroupRow.vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import CitySelect from '@/components/connect/CitySelect.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import OrganizationRow from '@/components/connect/OrganizationRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/search';
import type {
    EventItem,
    Group,
    Job,
    Member,
    Option,
    Organization,
    Post,
} from '@/types';

const props = defineProps<{
    filters: {
        q: string;
        profession: string | null;
        region: string;
        city: string;
    };
    regions: Option[];
    professions: Option[];
    members: Member[];
    organizations: Organization[];
    jobs: Job[];
    posts: Post[];
    groups: Group[];
    events: EventItem[];
}>();

const filters = reactive({
    q: props.filters.q,
    profession: props.filters.profession ?? '',
    region: props.filters.region,
    city: props.filters.city,
});

const apply = () => router.get(routes.index().url, filters);

// A city of another region would return nothing: it is cleared.
const pickRegion = () => {
    filters.city = '';
    apply();
};
</script>

<template>
    <Head title="Recherche" />

    <div class="mx-auto max-w-3xl space-y-4">
        <Panel>
            <form
                class="grid gap-2 sm:grid-cols-[1fr_16rem_auto]"
                role="search"
                @submit.prevent="apply"
            >
                <Input
                    v-model="filters.q"
                    type="search"
                    placeholder="Nom, spécialité, ville, offre, mot-clé…"
                    aria-label="Rechercher"
                />
                <NativeSelect
                    v-model="filters.profession"
                    :options="professions"
                    placeholder="Toutes les professions"
                    aria-label="Profession"
                    @change="apply"
                />
                <Button type="submit">Rechercher</Button>
                <NativeSelect
                    v-model="filters.region"
                    :options="regions"
                    placeholder="Toutes les régions"
                    aria-label="Région"
                    @change="pickRegion"
                />
                <CitySelect
                    v-model="filters.city"
                    :region="filters.region || null"
                    placeholder="Toutes les villes"
                    aria-label="Ville"
                    class="sm:col-span-2"
                    @change="apply"
                />
            </form>
        </Panel>

        <Panel v-if="members.length" :title="`Membres (${members.length})`">
            <ul class="space-y-4">
                <li v-for="member in members" :key="member.id">
                    <MemberRow :member="member" />
                </li>
            </ul>
        </Panel>

        <Panel
            v-if="organizations.length"
            :title="`Organismes (${organizations.length})`"
        >
            <ul class="space-y-4">
                <li
                    v-for="organization in organizations"
                    :key="organization.id"
                >
                    <OrganizationRow :organization="organization" />
                </li>
            </ul>
        </Panel>

        <Panel v-if="jobs.length" :title="`Offres (${jobs.length})`">
            <ul class="divide-y">
                <li v-for="job in jobs" :key="job.id" class="py-3 first:pt-0">
                    <JobRow :job="job" />
                </li>
            </ul>
        </Panel>

        <Panel v-if="groups.length" :title="`Groupes (${groups.length})`">
            <ul class="space-y-4">
                <li v-for="group in groups" :key="group.id">
                    <GroupRow :group="group" />
                </li>
            </ul>
        </Panel>

        <Panel v-if="events.length" :title="`Événements (${events.length})`">
            <ul class="divide-y">
                <li
                    v-for="event in events"
                    :key="event.id"
                    class="py-3 first:pt-0"
                >
                    <EventRow :event="event" />
                </li>
            </ul>
        </Panel>

        <template v-if="posts.length">
            <h2 class="px-1 pt-2 text-base font-semibold">
                Publications ({{ posts.length }})
            </h2>
            <PostCard v-for="post in posts" :key="post.id" :post="post" />
        </template>

        <div
            v-if="
                !members.length &&
                !organizations.length &&
                !jobs.length &&
                !groups.length &&
                !events.length &&
                !posts.length
            "
            class="rounded-xl border bg-card"
        >
            <EmptyState
                :icon="Search"
                :title="
                    filters.q ||
                    filters.profession ||
                    filters.region ||
                    filters.city
                        ? 'Aucun résultat'
                        : 'Recherchez un confrère, un organisme ou une offre'
                "
                description="Seuls les professionnels vérifiés et les organismes validés apparaissent dans la recherche."
            />
        </div>
    </div>
</template>
