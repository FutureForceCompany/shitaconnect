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
import routes from '@/routes/listings';
import type { Option } from '@/types';

const props = defineProps<{
    listing: {
        id: number;
        category: string;
        title: string;
        description: string;
        price: number | null;
        city: string;
        contact_phone: string | null;
        image: string | null;
    } | null;
    categories: Option[];
    defaultCity: string | null;
}>();

const form = useForm<{
    category: string;
    title: string;
    description: string;
    price: number | string;
    city: string;
    contact_phone: string;
    image: File | null;
}>({
    category: props.listing?.category ?? '',
    title: props.listing?.title ?? '',
    description: props.listing?.description ?? '',
    price: props.listing?.price ?? '',
    city: props.listing?.city ?? props.defaultCity ?? '',
    contact_phone: props.listing?.contact_phone ?? '',
    image: null,
});

const submit = () =>
    form.post(
        props.listing
            ? routes.update(props.listing.id).url
            : routes.store().url,
        { forceFormData: true },
    );
</script>

<template>
    <Head :title="listing ? 'Modifier l’annonce' : 'Déposer une annonce'" />

    <div class="mx-auto max-w-2xl">
        <Panel :title="listing ? 'Modifier l’annonce' : 'Déposer une annonce'">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="category">Catégorie</Label>
                    <NativeSelect
                        id="category"
                        v-model="form.category"
                        :options="categories"
                        placeholder="Choisir…"
                        required
                    />
                    <InputError :message="form.errors.category" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">Ville</Label>
                    <CitySelect id="city" v-model="form.city" required />
                    <InputError :message="form.errors.city" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="title">Titre</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        required
                        maxlength="160"
                    />
                    <InputError :message="form.errors.title" />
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
                <div class="grid gap-2">
                    <Label for="price">Prix en dirhams (facultatif)</Label>
                    <Input
                        id="price"
                        v-model="form.price"
                        type="number"
                        min="0"
                        step="1"
                    />
                    <InputError :message="form.errors.price" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Téléphone de contact (facultatif)</Label>
                    <Input id="phone" v-model="form.contact_phone" type="tel" />
                    <p class="text-xs text-muted-foreground">
                        Affiché aux membres vérifiés sur l’annonce.
                    </p>
                    <InputError :message="form.errors.contact_phone" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="image">Photo</Label>
                    <img
                        v-if="listing?.image"
                        :src="listing.image"
                        alt=""
                        class="h-28 rounded-md border object-cover"
                    />
                    <input
                        id="image"
                        type="file"
                        accept="image/*"
                        class="text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5"
                        @change="
                            form.image =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <InputError :message="form.errors.image" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ listing ? 'Enregistrer' : 'Publier l’annonce' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="routes.index()">Annuler</Link>
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
