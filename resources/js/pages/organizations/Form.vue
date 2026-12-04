<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import CitySelect from '@/components/connect/CitySelect.vue';
import LocationMap from '@/components/connect/LocationMap.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import type { City } from '@/lib/cities';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/organizations';
import type { Option } from '@/types';

const props = defineProps<{
    organization: {
        slug: string;
        name: string;
        type: string;
        city: string | null;
        address: string | null;
        website: string | null;
        phone: string | null;
        description: string | null;
        opening_hours: string | null;
        on_duty_until: string | null;
        booking_url: string | null;
        latitude: number | null;
        longitude: number | null;
        logo: string | null;
    } | null;
    types: Option[];
}>();

const form = useForm<{
    name: string;
    type: string;
    city: string;
    address: string;
    website: string;
    phone: string;
    description: string;
    opening_hours: string;
    on_duty_until: string;
    booking_url: string;
    latitude: number | null;
    longitude: number | null;
    logo: File | null;
}>({
    name: props.organization?.name ?? '',
    type: props.organization?.type ?? '',
    city: props.organization?.city ?? '',
    address: props.organization?.address ?? '',
    website: props.organization?.website ?? '',
    phone: props.organization?.phone ?? '',
    description: props.organization?.description ?? '',
    opening_hours: props.organization?.opening_hours ?? '',
    on_duty_until: props.organization?.on_duty_until ?? '',
    booking_url: props.organization?.booking_url ?? '',
    latitude: props.organization?.latitude ?? null,
    longitude: props.organization?.longitude ?? null,
    logo: null,
});

// Centre of the chosen city: where the map looks before a pin is set.
const cityCentre = ref<City | null>(null);

const movePin = (latitude: number, longitude: number) => {
    form.latitude = latitude;
    form.longitude = longitude;
};

const clearPin = () => {
    form.latitude = null;
    form.longitude = null;
};

// Kept out of the template: a literal "//" in an attribute confuses vue-tsc.
const websitePlaceholder = 'https://www.exemple.ma';
const bookingPlaceholder = 'https://…';

const submit = () =>
    form.post(
        props.organization
            ? routes.update(props.organization.slug).url
            : routes.store().url,
        { forceFormData: true },
    );
</script>

<template>
    <Head :title="organization ? 'Modifier la page' : 'Créer une page'" />

    <div class="mx-auto max-w-2xl">
        <Panel
            :title="
                organization
                    ? `Modifier ${organization.name}`
                    : 'Créer la page de votre cabinet ou organisme'
            "
        >
            <p v-if="!organization" class="mb-4 text-sm text-muted-foreground">
                Vous deviendrez administrateur de la page. Elle sera visible des
                membres après validation par l’équipe Shita.
            </p>

            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="name">Nom de l’organisme</Label>
                    <Input id="name" v-model="form.name" required />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="type">Type</Label>
                    <NativeSelect
                        id="type"
                        v-model="form.type"
                        :options="types"
                        placeholder="Choisir…"
                        required
                    />
                    <InputError :message="form.errors.type" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">Ville</Label>
                    <CitySelect
                        id="city"
                        v-model="form.city"
                        @picked="cityCentre = $event"
                    />
                    <InputError :message="form.errors.city" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="address">Adresse</Label>
                    <Input id="address" v-model="form.address" />
                    <InputError :message="form.errors.address" />
                </div>
                <div class="grid gap-2">
                    <Label for="website">Site web</Label>
                    <Input
                        id="website"
                        v-model="form.website"
                        type="url"
                        :placeholder="websitePlaceholder"
                    />
                    <InputError :message="form.errors.website" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Téléphone</Label>
                    <Input id="phone" v-model="form.phone" type="tel" />
                    <InputError :message="form.errors.phone" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label>Emplacement sur la carte</Label>
                    <p class="text-xs text-muted-foreground">
                        Choisissez la ville, puis cliquez sur la carte à
                        l’endroit exact de l’établissement.
                    </p>
                    <LocationMap
                        :latitude="form.latitude"
                        :longitude="form.longitude"
                        :center="cityCentre"
                        editable
                        @move="movePin"
                    />
                    <p
                        v-if="form.latitude !== null"
                        class="flex items-center gap-3 text-xs text-muted-foreground"
                    >
                        Repère placé ({{ form.latitude }}, {{ form.longitude }})
                        <button
                            type="button"
                            class="underline"
                            @click="clearPin"
                        >
                            Retirer le repère
                        </button>
                    </p>
                    <InputError
                        :message="form.errors.latitude || form.errors.longitude"
                    />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="hours">Horaires d’ouverture</Label>
                    <TextArea
                        id="hours"
                        v-model="form.opening_hours"
                        rows="2"
                        maxlength="500"
                        placeholder="Lun–Ven 9 h–18 h, Sam 9 h–13 h"
                    />
                    <InputError :message="form.errors.opening_hours" />
                </div>
                <div class="grid gap-2">
                    <Label for="duty">De garde jusqu’au (facultatif)</Label>
                    <Input id="duty" v-model="form.on_duty_until" type="date" />
                    <p class="text-xs text-muted-foreground">
                        Pharmacie ou cabinet de garde : signalé dans l’annuaire
                        jusqu’à cette date.
                    </p>
                    <InputError :message="form.errors.on_duty_until" />
                </div>
                <div class="grid gap-2">
                    <Label for="booking">Lien de prise de rendez-vous</Label>
                    <Input
                        id="booking"
                        v-model="form.booking_url"
                        type="url"
                        :placeholder="bookingPlaceholder"
                    />
                    <p class="text-xs text-muted-foreground">
                        Par exemple votre page Shitadoc.
                    </p>
                    <InputError :message="form.errors.booking_url" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="description">Présentation</Label>
                    <TextArea
                        id="description"
                        v-model="form.description"
                        rows="5"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="logo">Logo</Label>
                    <input
                        id="logo"
                        type="file"
                        accept="image/*"
                        class="text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5"
                        @change="
                            form.logo =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <InputError :message="form.errors.logo" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ organization ? 'Enregistrer' : 'Créer la page' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link
                            :href="
                                organization
                                    ? routes.show(organization.slug)
                                    : routes.index()
                            "
                        >
                            Annuler
                        </Link>
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
