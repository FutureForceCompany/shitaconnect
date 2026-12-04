<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CitySelect from '@/components/connect/CitySelect.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/replacements';
import type { Option } from '@/types';

const props = defineProps<{
    professions: Option[];
    kinds: Option[];
    defaults: {
        profession: string;
        specialty: string | null;
        city: string | null;
    };
}>();

const form = useForm({
    kind: 'replacement',
    profession: props.defaults.profession,
    specialty: props.defaults.specialty ?? '',
    city: props.defaults.city ?? '',
    starts_on: '',
    ends_on: '',
    details: '',
});

const submit = () => form.post(routes.store().url);
</script>

<template>
    <Head title="Publier des dates" />

    <div class="mx-auto max-w-2xl">
        <Panel title="Chercher un remplaçant ou couvrir une garde">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="kind">Type</Label>
                    <NativeSelect
                        id="kind"
                        v-model="form.kind"
                        :options="kinds"
                        required
                    />
                    <InputError :message="form.errors.kind" />
                </div>
                <div class="grid gap-2">
                    <Label for="profession">Profession recherchée</Label>
                    <NativeSelect
                        id="profession"
                        v-model="form.profession"
                        :options="professions"
                        required
                    />
                    <InputError :message="form.errors.profession" />
                </div>
                <div class="grid gap-2">
                    <Label for="specialty">Spécialité</Label>
                    <Input id="specialty" v-model="form.specialty" />
                    <InputError :message="form.errors.specialty" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">Ville</Label>
                    <CitySelect id="city" v-model="form.city" required />
                    <InputError :message="form.errors.city" />
                </div>
                <div class="grid gap-2">
                    <Label for="starts">Du</Label>
                    <Input
                        id="starts"
                        v-model="form.starts_on"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.starts_on" />
                </div>
                <div class="grid gap-2">
                    <Label for="ends">Au</Label>
                    <Input
                        id="ends"
                        v-model="form.ends_on"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.ends_on" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="details">Précisions</Label>
                    <TextArea
                        id="details"
                        v-model="form.details"
                        rows="4"
                        maxlength="3000"
                        placeholder="Horaires, type d’activité, conditions…"
                    />
                    <InputError :message="form.errors.details" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        Publier
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="routes.index()">Annuler</Link>
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
