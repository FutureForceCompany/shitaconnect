<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import routes from '@/routes/groups';

const props = defineProps<{
    group: {
        slug: string;
        name: string;
        description: string;
        rules: string | null;
        visibility: 'open' | 'closed';
    } | null;
}>();

const form = useForm({
    name: props.group?.name ?? '',
    description: props.group?.description ?? '',
    rules: props.group?.rules ?? '',
    visibility: props.group?.visibility ?? 'open',
});

const heading = props.group ? 'Modifier le groupe' : 'Créer un groupe';

const visibilities = [
    { value: 'open', label: 'Ouvert — tout membre vérifié peut rejoindre' },
    { value: 'closed', label: 'Sur demande — les administrateurs valident' },
];

const submit = () =>
    props.group
        ? form.put(routes.update(props.group.slug).url)
        : form.post(routes.store().url);
</script>

<template>
    <Head :title="heading" />

    <div class="mx-auto max-w-2xl">
        <Panel :title="heading">
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="name">Nom du groupe</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        maxlength="100"
                        placeholder="Ex. Pharmaciens d’officine — Rabat"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="description">À quoi sert ce groupe ?</Label>
                    <TextArea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        required
                        maxlength="2000"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="visibility">Accès</Label>
                    <NativeSelect
                        id="visibility"
                        v-model="form.visibility"
                        :options="visibilities"
                        required
                    />
                    <p class="text-xs text-muted-foreground">
                        Dans tous les cas, seuls les membres du groupe lisent
                        ses discussions.
                    </p>
                    <InputError :message="form.errors.visibility" />
                </div>
                <div class="grid gap-2">
                    <Label for="rules">Règles du groupe (facultatif)</Label>
                    <TextArea
                        id="rules"
                        v-model="form.rules"
                        rows="4"
                        maxlength="3000"
                        placeholder="Ex. Aucune donnée permettant d’identifier un patient."
                    />
                    <InputError :message="form.errors.rules" />
                </div>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ group ? 'Enregistrer' : 'Créer le groupe' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link
                            :href="
                                group ? routes.show(group.slug) : routes.index()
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
