<script setup lang="ts">
import CitySelect from '@/components/connect/CitySelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/events';
import type { Option } from '@/types';

const props = defineProps<{
    event: {
        id: number;
        title: string;
        description: string;
        format: 'in_person' | 'online';
        location: string | null;
        city: string | null;
        url: string | null;
        starts_at: string;
        ends_at: string | null;
        training_hours: number | null;
        organization_id: number | null;
        group_id: number | null;
    } | null;
    organizations: Option[];
    groups: Option[];
    preselectedGroup: string | null;
}>();

const form = useForm({
    title: props.event?.title ?? '',
    description: props.event?.description ?? '',
    format: props.event?.format ?? 'in_person',
    location: props.event?.location ?? '',
    city: props.event?.city ?? '',
    url: props.event?.url ?? '',
    starts_at: props.event?.starts_at ?? '',
    ends_at: props.event?.ends_at ?? '',
    training_hours: props.event?.training_hours ?? ('' as number | string),
    organization_id: props.event?.organization_id
        ? String(props.event.organization_id)
        : '',
    group_id: props.event?.group_id
        ? String(props.event.group_id)
        : (props.preselectedGroup ?? ''),
});

const heading = props.event ? 'Modifier l’événement' : 'Créer un événement';

const formats = [
    { value: 'in_person', label: 'En présentiel' },
    { value: 'online', label: 'En ligne' },
];

const linkPlaceholder = 'https://…';

const submit = () =>
    props.event
        ? form.put(routes.update(props.event.id).url)
        : form.post(routes.store().url);
</script>

<template>
    <Head :title="heading" />

    <div class="mx-auto max-w-2xl">
        <Panel :title="heading">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="title">Titre</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        required
                        maxlength="150"
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="starts">Début</Label>
                    <Input
                        id="starts"
                        v-model="form.starts_at"
                        type="datetime-local"
                        required
                    />
                    <InputError :message="form.errors.starts_at" />
                </div>
                <div class="grid gap-2">
                    <Label for="ends">Fin (facultatif)</Label>
                    <Input
                        id="ends"
                        v-model="form.ends_at"
                        type="datetime-local"
                    />
                    <InputError :message="form.errors.ends_at" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="hours">
                        Heures de formation (facultatif)
                    </Label>
                    <Input
                        id="hours"
                        v-model="form.training_hours"
                        type="number"
                        min="0.5"
                        max="99"
                        step="0.5"
                    />
                    <p class="text-xs text-muted-foreground">
                        Renseignez-les pour délivrer une attestation aux
                        participants dont vous confirmerez la présence.
                    </p>
                    <InputError :message="form.errors.training_hours" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="format">Format</Label>
                    <NativeSelect
                        id="format"
                        v-model="form.format"
                        :options="formats"
                        required
                    />
                    <InputError :message="form.errors.format" />
                </div>
                <template v-if="form.format === 'in_person'">
                    <div class="grid gap-2">
                        <Label for="location">Lieu</Label>
                        <Input
                            id="location"
                            v-model="form.location"
                            required
                            placeholder="Ex. Faculté de médecine, amphi B"
                        />
                        <InputError :message="form.errors.location" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="city">Ville</Label>
                        <CitySelect id="city" v-model="form.city" />
                        <InputError :message="form.errors.city" />
                    </div>
                </template>
                <div v-else class="grid gap-2 sm:col-span-2">
                    <Label for="url">Lien de connexion</Label>
                    <Input
                        id="url"
                        v-model="form.url"
                        type="url"
                        required
                        :placeholder="linkPlaceholder"
                    />
                    <p class="text-xs text-muted-foreground">
                        Affiché uniquement aux participants inscrits.
                    </p>
                    <InputError :message="form.errors.url" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="description">Description</Label>
                    <TextArea
                        id="description"
                        v-model="form.description"
                        rows="6"
                        required
                        maxlength="5000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div v-if="organizations.length" class="grid gap-2">
                    <Label for="organization">Organisé par</Label>
                    <NativeSelect
                        id="organization"
                        v-model="form.organization_id"
                        :options="organizations"
                        placeholder="Moi-même"
                    />
                    <InputError :message="form.errors.organization_id" />
                </div>
                <div v-if="groups.length" class="grid gap-2">
                    <Label for="group">Visible par</Label>
                    <NativeSelect
                        id="group"
                        v-model="form.group_id"
                        :options="groups"
                        placeholder="Tous les membres vérifiés"
                    />
                    <InputError :message="form.errors.group_id" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ event ? 'Enregistrer' : 'Publier l’événement' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link
                            :href="
                                event ? routes.show(event.id) : routes.index()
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
