<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/advice';
import type { Option } from '@/types';

const props = defineProps<{
    professions: Option[];
    specialties: string[];
    defaults: { profession: string };
}>();

const form = useForm({
    profession: props.defaults.profession,
    specialty: '',
    title: '',
    body: '',
    anonymised: false,
});

const submit = () => form.post(routes.store().url);
</script>

<template>
    <Head title="Demander un avis" />

    <div class="mx-auto max-w-2xl">
        <Panel title="Demander un avis à des confrères">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="profession">Profession visée</Label>
                    <NativeSelect
                        id="profession"
                        v-model="form.profession"
                        :options="professions"
                        placeholder="Toutes les professions"
                    />
                    <InputError :message="form.errors.profession" />
                </div>
                <div class="grid gap-2">
                    <Label for="specialty">Spécialité visée</Label>
                    <Input
                        id="specialty"
                        v-model="form.specialty"
                        list="specialties"
                        placeholder="Toutes (facultatif)"
                    />
                    <datalist id="specialties">
                        <option
                            v-for="specialty in specialties"
                            :key="specialty"
                            :value="specialty"
                        />
                    </datalist>
                    <InputError :message="form.errors.specialty" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="title">Votre question</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        required
                        maxlength="160"
                        placeholder="Ex. Conduite à tenir devant…"
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="body">Contexte</Label>
                    <TextArea
                        id="body"
                        v-model="form.body"
                        rows="7"
                        required
                        maxlength="5000"
                    />
                    <InputError :message="form.errors.body" />
                </div>
                <label
                    class="flex items-start gap-3 rounded-lg bg-brand-soft p-3 text-sm sm:col-span-2"
                >
                    <input
                        v-model="form.anonymised"
                        type="checkbox"
                        class="mt-1"
                    />
                    <span>
                        <ShieldCheck
                            class="mr-1 inline size-4 text-brand-ink"
                        />
                        Je confirme que ma demande ne contient aucune donnée
                        permettant d’identifier une personne (nom, date de
                        naissance, photo reconnaissable, numéro de dossier).
                    </span>
                </label>
                <InputError
                    class="sm:col-span-2"
                    :message="form.errors.anonymised"
                />
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        Envoyer la demande
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="routes.index()">Annuler</Link>
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
