<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/jobs';
import type { Option, Organization } from '@/types';

const props = defineProps<{
    organizations: Organization[];
    professions: Option[];
    contractTypes: Option[];
}>();

const form = useForm({
    organization_id: props.organizations[0]?.id ?? '',
    title: '',
    contract_type: '',
    profession: '',
    city: props.organizations[0]?.city ?? '',
    description: '',
    closes_on: '',
});

const submit = () => form.post(routes.store().url);
</script>

<template>
    <Head title="Publier une offre" />

    <div class="mx-auto max-w-2xl">
        <Panel title="Publier une offre">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="organization">Organisme</Label>
                    <NativeSelect
                        id="organization"
                        v-model="form.organization_id"
                        :options="
                            organizations.map((organization) => ({
                                value: String(organization.id),
                                label: organization.name,
                            }))
                        "
                        required
                    />
                    <InputError :message="form.errors.organization_id" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="title">Intitulé du poste</Label>
                    <Input id="title" v-model="form.title" required />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="contract">Type de contrat</Label>
                    <NativeSelect
                        id="contract"
                        v-model="form.contract_type"
                        :options="contractTypes"
                        placeholder="Choisir…"
                        required
                    />
                    <InputError :message="form.errors.contract_type" />
                </div>
                <div class="grid gap-2">
                    <Label for="profession">Profession recherchée</Label>
                    <NativeSelect
                        id="profession"
                        v-model="form.profession"
                        :options="professions"
                        placeholder="Toutes"
                    />
                    <InputError :message="form.errors.profession" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">Ville</Label>
                    <Input id="city" v-model="form.city" />
                    <InputError :message="form.errors.city" />
                </div>
                <div class="grid gap-2">
                    <Label for="closes">Date limite (facultatif)</Label>
                    <Input id="closes" v-model="form.closes_on" type="date" />
                    <InputError :message="form.errors.closes_on" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="description">Description</Label>
                    <TextArea
                        id="description"
                        v-model="form.description"
                        rows="8"
                        required
                    />
                    <InputError :message="form.errors.description" />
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
