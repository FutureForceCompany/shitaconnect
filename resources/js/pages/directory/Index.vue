<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { MapPinned, Phone, Star } from '@lucide/vue';
import { computed, reactive } from 'vue';
import CitySelect from '@/components/connect/CitySelect.vue';
import DirectoryMap from '@/components/connect/DirectoryMap.vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { directory } from '@/routes';
import routes from '@/routes/organizations';
import type { Option, Organization } from '@/types';

type Entry = Organization & {
    address: string | null;
    phone: string | null;
    latitude: number | null;
    longitude: number | null;
    on_duty: boolean;
    rating: number | null;
};

const props = defineProps<{
    organizations: Entry[];
    filters: {
        type: string | null;
        region: string;
        city: string;
        on_duty: boolean;
    };
    types: Option[];
    regions: Option[];
}>();

const filters = reactive({
    type: props.filters.type ?? '',
    region: props.filters.region,
    city: props.filters.city,
    on_duty: props.filters.on_duty,
});

const apply = () =>
    router.get(directory().url, {
        ...filters,
        on_duty: filters.on_duty ? 1 : undefined,
    });

const pickRegion = () => {
    filters.city = '';
    apply();
};

const pins = computed(() =>
    props.organizations
        .filter((entry) => entry.latitude !== null && entry.longitude !== null)
        .map((entry) => ({
            id: entry.id,
            name: entry.name,
            detail: [entry.type, entry.on_duty ? 'De garde' : null]
                .filter(Boolean)
                .join(' · '),
            url: routes.show(entry.slug).url,
            lat: entry.latitude!,
            lng: entry.longitude!,
            highlighted: entry.on_duty,
        })),
);
</script>

<template>
    <Head title="Annuaire" />

    <div class="mx-auto max-w-4xl space-y-4">
        <div>
            <h1 class="text-xl font-bold">Annuaire des établissements</h1>
            <p class="text-sm text-muted-foreground">
                Cabinets, pharmacies, laboratoires et cliniques validés, sur la
                carte. En vert : de garde.
            </p>
        </div>

        <form
            class="grid gap-2 rounded-xl border bg-card p-3 shadow-xs sm:grid-cols-3"
            @submit.prevent="apply"
        >
            <NativeSelect
                v-model="filters.type"
                :options="types"
                placeholder="Tous les types"
                aria-label="Type"
                @change="apply"
            />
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
                @change="apply"
            />
            <label class="flex items-center gap-2 text-sm sm:col-span-3">
                <input
                    v-model="filters.on_duty"
                    type="checkbox"
                    @change="apply"
                />
                Seulement les établissements de garde
            </label>
        </form>

        <DirectoryMap :pins="pins" />
        <p class="px-1 text-xs text-muted-foreground">
            {{ pins.length }} établissement{{
                pins.length > 1 ? 's' : ''
            }}
            situé{{ pins.length > 1 ? 's' : '' }} sur
            {{ organizations.length }}. Les autres n’ont pas encore placé leur
            repère.
        </p>

        <Panel>
            <ul v-if="organizations.length" class="divide-y">
                <li
                    v-for="entry in organizations"
                    :key="entry.id"
                    class="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
                >
                    <MemberAvatar :name="entry.name" :src="entry.logo" square />
                    <div class="min-w-40 flex-1">
                        <Link
                            :href="routes.show(entry.slug)"
                            class="font-semibold hover:underline"
                        >
                            {{ entry.name }}
                        </Link>
                        <p class="text-sm text-muted-foreground">
                            {{
                                [entry.type, entry.address, entry.city]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p
                            class="mt-0.5 flex flex-wrap items-center gap-2 text-xs"
                        >
                            <Badge v-if="entry.on_duty">De garde</Badge>
                            <span
                                v-if="entry.rating !== null"
                                class="inline-flex items-center gap-1"
                            >
                                <Star class="size-3.5 fill-brand text-brand" />
                                {{
                                    entry.rating.toLocaleString('fr-FR', {
                                        minimumFractionDigits: 1,
                                    })
                                }}
                                sur Google
                            </span>
                        </p>
                    </div>
                    <a
                        v-if="entry.phone"
                        :href="`tel:${entry.phone}`"
                        class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                    >
                        <Phone class="size-4" /> Appeler
                    </a>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="MapPinned"
                title="Aucun établissement ne correspond"
                description="Élargissez la zone ou retirez un filtre."
            />
        </Panel>
    </div>
</template>
