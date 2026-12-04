<script setup lang="ts">
import DatePicker from '@/components/connect/DatePicker.vue';
import CitySelect from '@/components/connect/CitySelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SelectField from '@/components/connect/SelectField.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/jobs';
import type { Option, Organization } from '@/types';

const props = defineProps<{
    job: {
        id: number;
        organization_id: number;
        title: string;
        contract_type: string;
        profession: string | null;
        city: string | null;
        description: string;
        closes_on: string | null;
    } | null;
    organizations: Organization[];
    professions: Option[];
    contractTypes: Option[];
}>();

const form = useForm({
    organization_id:
        props.job?.organization_id ?? props.organizations[0]?.id ?? '',
    title: props.job?.title ?? '',
    contract_type: props.job?.contract_type ?? '',
    profession: props.job?.profession ?? '',
    city: props.job
        ? (props.job.city ?? '')
        : (props.organizations[0]?.city ?? ''),
    description: props.job?.description ?? '',
    closes_on: props.job?.closes_on ?? '',
});

const heading = props.job ? 'Modifier l’offre' : 'Publier une offre';

const submit = () =>
    props.job
        ? form.put(routes.update(props.job.id).url)
        : form.post(routes.store().url);
</script>

<template>
    <Head :title="heading" />

    <div class="mx-auto max-w-2xl">
        <Panel :title="heading">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="organization">Organisme</Label>
                    <SelectField
                        id="organization"
                        v-model="form.organization_id"
                        :options="
                            organizations.map((organization) => ({
                                value: String(organization.id),
                                label: organization.name,
                            }))
                        "
                        :disabled="!!job"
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
                    <SelectField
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
                    <SelectField
                        id="profession"
                        v-model="form.profession"
                        :options="professions"
                        placeholder="Toutes"
                    />
                    <InputError :message="form.errors.profession" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">Ville</Label>
                    <CitySelect id="city" v-model="form.city" />
                    <InputError :message="form.errors.city" />
                </div>
                <div class="grid gap-2">
                    <Label for="closes">Date limite (facultatif)</Label>
                    <DatePicker id="closes" v-model="form.closes_on" />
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
                        {{ job ? 'Enregistrer' : 'Publier' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link
                            :href="job ? routes.show(job.id) : routes.index()"
                        >
                            Annuler
                        </Link>
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
