<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Panel from '@/components/connect/Panel.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { monthYear } from '@/lib/format';
import educationRoutes from '@/routes/educations';
import experienceRoutes from '@/routes/experiences';
import me from '@/routes/me';
import members from '@/routes/members';
import type { Education, Experience, Option } from '@/types';

const props = defineProps<{
    profile: {
        headline: string | null;
        profession: string;
        specialty: string | null;
        city: string | null;
        phone: string | null;
        bio: string | null;
        avatar: string | null;
    };
    professions: Option[];
    experiences: Experience[];
    educations: Education[];
}>();

const user = computed(() => usePage().props.auth.user);

const form = useForm<{
    headline: string;
    profession: string;
    specialty: string;
    city: string;
    phone: string;
    bio: string;
    avatar: File | null;
}>({
    headline: props.profile.headline ?? '',
    profession: props.profile.profession,
    specialty: props.profile.specialty ?? '',
    city: props.profile.city ?? '',
    phone: props.profile.phone ?? '',
    bio: props.profile.bio ?? '',
    avatar: null,
});

const save = () =>
    form.post(me.update().url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset('avatar'),
    });

const experience = useForm({
    title: '',
    organization_name: '',
    city: '',
    started_on: '',
    ended_on: '',
    description: '',
});
const addingExperience = ref(false);

const saveExperience = () =>
    experience.post(experienceRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            experience.reset();
            addingExperience.value = false;
        },
    });

const education = useForm({
    school: '',
    degree: '',
    field: '',
    start_year: '',
    end_year: '',
});
const addingEducation = ref(false);

const saveEducation = () =>
    education.post(educationRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            education.reset();
            addingEducation.value = false;
        },
    });

const destroy = (url: string) => {
    if (confirm('Supprimer cet élément ?')) {
        router.delete(url, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Modifier mon profil" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-bold">Mon profil professionnel</h1>
            <Button variant="outline" as-child>
                <Link :href="members.show(user.id)">Voir mon profil</Link>
            </Button>
        </div>

        <Panel title="Présentation">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
                <div class="flex items-center gap-4 sm:col-span-2">
                    <MemberAvatar
                        :name="user.name"
                        :src="profile.avatar"
                        size="lg"
                    />
                    <div class="grid gap-1">
                        <Label for="avatar">Photo de profil</Label>
                        <input
                            id="avatar"
                            type="file"
                            accept="image/*"
                            class="text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5"
                            @change="
                                form.avatar =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                        <InputError :message="form.errors.avatar" />
                    </div>
                </div>

                <div class="grid gap-2 sm:col-span-2">
                    <Label for="headline">Titre</Label>
                    <Input
                        id="headline"
                        v-model="form.headline"
                        maxlength="160"
                        placeholder="Ex. Cardiologue · CHU Ibn Sina"
                    />
                    <InputError :message="form.errors.headline" />
                </div>

                <div class="grid gap-2">
                    <Label for="profession">Profession</Label>
                    <NativeSelect
                        id="profession"
                        v-model="form.profession"
                        :options="professions"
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
                    <Input id="city" v-model="form.city" />
                    <InputError :message="form.errors.city" />
                </div>

                <div class="grid gap-2">
                    <Label for="phone">Téléphone</Label>
                    <Input
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        autocomplete="tel"
                    />
                    <p class="text-xs text-muted-foreground">
                        Non affiché sur votre profil. Utilisé uniquement par
                        l’équipe Shita.
                    </p>
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="grid gap-2 sm:col-span-2">
                    <Label for="bio">À propos</Label>
                    <TextArea
                        id="bio"
                        v-model="form.bio"
                        rows="5"
                        maxlength="3000"
                    />
                    <InputError :message="form.errors.bio" />
                </div>

                <div class="sm:col-span-2">
                    <Button type="submit" :disabled="form.processing">
                        Enregistrer
                    </Button>
                </div>
            </form>
        </Panel>

        <Panel title="Expérience">
            <template #actions>
                <Button
                    v-if="!addingExperience"
                    variant="outline"
                    size="sm"
                    @click="addingExperience = true"
                >
                    Ajouter
                </Button>
            </template>

            <ul v-if="experiences.length" class="divide-y">
                <li
                    v-for="item in experiences"
                    :key="item.id"
                    class="flex items-start justify-between gap-3 py-3 first:pt-0"
                >
                    <div>
                        <p class="font-semibold">{{ item.title }}</p>
                        <p class="text-sm">{{ item.organization_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ monthYear(item.started_on) }} –
                            {{
                                item.ended_on
                                    ? monthYear(item.ended_on)
                                    : 'aujourd’hui'
                            }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Supprimer l’expérience"
                        @click="destroy(experienceRoutes.destroy(item.id).url)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            </ul>
            <p
                v-else-if="!addingExperience"
                class="text-sm text-muted-foreground"
            >
                Ajoutez vos postes pour que vos confrères vous retrouvent.
            </p>

            <form
                v-if="addingExperience"
                class="mt-4 grid gap-4 border-t pt-4 sm:grid-cols-2"
                @submit.prevent="saveExperience"
            >
                <div class="grid gap-2">
                    <Label for="exp-title">Poste</Label>
                    <Input id="exp-title" v-model="experience.title" required />
                    <InputError :message="experience.errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="exp-org">Établissement</Label>
                    <Input
                        id="exp-org"
                        v-model="experience.organization_name"
                        required
                    />
                    <InputError
                        :message="experience.errors.organization_name"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="exp-start">Début</Label>
                    <Input
                        id="exp-start"
                        v-model="experience.started_on"
                        type="date"
                        required
                    />
                    <InputError :message="experience.errors.started_on" />
                </div>
                <div class="grid gap-2">
                    <Label for="exp-end">Fin (vide si en cours)</Label>
                    <Input
                        id="exp-end"
                        v-model="experience.ended_on"
                        type="date"
                    />
                    <InputError :message="experience.errors.ended_on" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="exp-city">Ville</Label>
                    <Input id="exp-city" v-model="experience.city" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="exp-description">Description</Label>
                    <TextArea
                        id="exp-description"
                        v-model="experience.description"
                        rows="3"
                    />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="experience.processing">
                        Ajouter l’expérience
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="addingExperience = false"
                    >
                        Annuler
                    </Button>
                </div>
            </form>
        </Panel>

        <Panel title="Formation">
            <template #actions>
                <Button
                    v-if="!addingEducation"
                    variant="outline"
                    size="sm"
                    @click="addingEducation = true"
                >
                    Ajouter
                </Button>
            </template>

            <ul v-if="educations.length" class="divide-y">
                <li
                    v-for="item in educations"
                    :key="item.id"
                    class="flex items-start justify-between gap-3 py-3 first:pt-0"
                >
                    <div>
                        <p class="font-semibold">{{ item.school }}</p>
                        <p class="text-sm">
                            {{
                                [item.degree, item.field]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                [item.start_year, item.end_year]
                                    .filter(Boolean)
                                    .join(' – ')
                            }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Supprimer la formation"
                        @click="destroy(educationRoutes.destroy(item.id).url)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            </ul>
            <p
                v-else-if="!addingEducation"
                class="text-sm text-muted-foreground"
            >
                Ajoutez vos diplômes et formations.
            </p>

            <form
                v-if="addingEducation"
                class="mt-4 grid gap-4 border-t pt-4 sm:grid-cols-2"
                @submit.prevent="saveEducation"
            >
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="edu-school">Établissement</Label>
                    <Input
                        id="edu-school"
                        v-model="education.school"
                        required
                    />
                    <InputError :message="education.errors.school" />
                </div>
                <div class="grid gap-2">
                    <Label for="edu-degree">Diplôme</Label>
                    <Input
                        id="edu-degree"
                        v-model="education.degree"
                        required
                    />
                    <InputError :message="education.errors.degree" />
                </div>
                <div class="grid gap-2">
                    <Label for="edu-field">Domaine</Label>
                    <Input id="edu-field" v-model="education.field" />
                </div>
                <div class="grid gap-2">
                    <Label for="edu-start">Année de début</Label>
                    <Input
                        id="edu-start"
                        v-model="education.start_year"
                        type="number"
                        min="1950"
                        max="2100"
                    />
                    <InputError :message="education.errors.start_year" />
                </div>
                <div class="grid gap-2">
                    <Label for="edu-end">Année de fin</Label>
                    <Input
                        id="edu-end"
                        v-model="education.end_year"
                        type="number"
                        min="1950"
                        max="2100"
                    />
                    <InputError :message="education.errors.end_year" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="education.processing">
                        Ajouter la formation
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="addingEducation = false"
                    >
                        Annuler
                    </Button>
                </div>
            </form>
        </Panel>
    </div>
</template>
