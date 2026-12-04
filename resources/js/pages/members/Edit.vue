<script setup lang="ts">
import DatePicker from '@/components/connect/DatePicker.vue';
import CitySelect from '@/components/connect/CitySelect.vue';
import CompletionMeter from '@/components/connect/CompletionMeter.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Camera,
    Circle,
    CircleCheck,
    Pencil,
    Plus,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import SelectField from '@/components/connect/SelectField.vue';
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
import skillRoutes from '@/routes/skills';
import members from '@/routes/members';
import type { Education, Experience, Option, ProfileCompletion } from '@/types';

const props = defineProps<{
    profile: {
        headline: string | null;
        availability: string | null;
        profession: string;
        specialty: string | null;
        city: string | null;
        phone: string | null;
        bio: string | null;
        avatar: string | null;
        cover: string | null;
    };
    professions: Option[];
    availabilities: Option[];
    skills: { id: number; name: string }[];
    experiences: Experience[];
    educations: Education[];
    completion: ProfileCompletion;
}>();

const user = computed(() => usePage().props.auth.user);

const form = useForm<{
    headline: string;
    availability: string;
    profession: string;
    specialty: string;
    city: string;
    phone: string;
    bio: string;
    avatar: File | null;
    cover: File | null;
    remove_cover: boolean;
}>({
    headline: props.profile.headline ?? '',
    availability: props.profile.availability ?? '',
    profession: props.profile.profession,
    specialty: props.profile.specialty ?? '',
    city: props.profile.city ?? '',
    phone: props.profile.phone ?? '',
    bio: props.profile.bio ?? '',
    avatar: null,
    cover: null,
    remove_cover: false,
});

// Photo and cover are previewed as soon as they are chosen, saved on demand.
const avatarInput = ref<HTMLInputElement | null>(null);
const coverInput = ref<HTMLInputElement | null>(null);
const avatarPreview = ref<string | null>(null);
const coverPreview = ref<string | null>(null);
const imageError = ref('');

const coverShown = computed(() =>
    form.remove_cover ? null : (coverPreview.value ?? props.profile.cover),
);
const imagesChanged = computed(
    () => !!form.avatar || !!form.cover || form.remove_cover,
);

const forget = (target: typeof avatarPreview) => {
    if (target.value) {
        URL.revokeObjectURL(target.value);
        target.value = null;
    }
};

const pickImage = (kind: 'avatar' | 'cover', event: Event) => {
    const field = event.target as HTMLInputElement;
    const file = field.files?.[0] ?? null;
    field.value = '';

    if (!file) {
        return;
    }

    if (!file.type.startsWith('image/') || file.size > 4 * 1024 * 1024) {
        imageError.value = 'Choisissez une image de 4 Mo au plus.';

        return;
    }

    imageError.value = '';
    const preview = kind === 'avatar' ? avatarPreview : coverPreview;
    forget(preview);
    preview.value = URL.createObjectURL(file);
    form[kind] = file;

    if (kind === 'cover') {
        form.remove_cover = false;
    }
};

const removeCover = () => {
    forget(coverPreview);
    form.cover = null;
    // Nothing saved yet: removing the preview is enough.
    form.remove_cover = !!props.profile.cover;
};

const resetImages = () => {
    forget(avatarPreview);
    forget(coverPreview);
    imageError.value = '';
    form.reset('avatar', 'cover', 'remove_cover');
};

onBeforeUnmount(() => {
    forget(avatarPreview);
    forget(coverPreview);
});

const save = () =>
    form.post(me.update().url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: resetImages,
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
// null = new entry, otherwise the id being edited.
const experienceId = ref<number | null>(null);

const newExperience = () => {
    experience.reset();
    experienceId.value = null;
    addingExperience.value = true;
};

const editExperience = (item: Experience) => {
    experience.title = item.title;
    experience.organization_name = item.organization_name;
    experience.city = item.city ?? '';
    experience.started_on = item.started_on;
    experience.ended_on = item.ended_on ?? '';
    experience.description = item.description ?? '';
    experienceId.value = item.id;
    addingExperience.value = true;
};

const saveExperience = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            experience.reset();
            addingExperience.value = false;
        },
    };

    if (experienceId.value) {
        experience.put(
            experienceRoutes.update(experienceId.value).url,
            options,
        );
    } else {
        experience.post(experienceRoutes.store().url, options);
    }
};

/** From a few years ahead (studies in progress) back to 1960. */
const years = Array.from(
    { length: new Date().getFullYear() + 8 - 1959 },
    (_, i) => {
        const year = String(new Date().getFullYear() + 7 - i);

        return { value: year, label: year };
    },
);

const education = useForm({
    school: '',
    degree: '',
    field: '',
    start_year: '',
    end_year: '',
});
const addingEducation = ref(false);
const educationId = ref<number | null>(null);

const newEducation = () => {
    education.reset();
    educationId.value = null;
    addingEducation.value = true;
};

const editEducation = (item: Education) => {
    education.school = item.school;
    education.degree = item.degree;
    education.field = item.field ?? '';
    education.start_year = item.start_year ? String(item.start_year) : '';
    education.end_year = item.end_year ? String(item.end_year) : '';
    educationId.value = item.id;
    addingEducation.value = true;
};

const saveEducation = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            education.reset();
            addingEducation.value = false;
        },
    };

    if (educationId.value) {
        education.put(educationRoutes.update(educationId.value).url, options);
    } else {
        education.post(educationRoutes.store().url, options);
    }
};

const skill = useForm({ name: '' });

const addSkill = () =>
    skill.post(skillRoutes.store().url, {
        preserveScroll: true,
        onSuccess: () => skill.reset(),
    });

const removeSkill = (id: number) =>
    router.delete(skillRoutes.destroy(id).url, { preserveScroll: true });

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

        <Panel
            :title="`Profil complété à ${completion.percent} %`"
            data-test="completion-panel"
        >
            <CompletionMeter :percent="completion.percent" />
            <p class="mt-3 text-sm text-muted-foreground">
                {{
                    completion.percent === 100
                        ? 'Votre profil est complet : il inspire confiance et ressort mieux dans la recherche.'
                        : 'Un profil complet est plus consulté et reçoit plus d’invitations.'
                }}
            </p>
            <ul class="mt-3 grid gap-1.5 text-sm sm:grid-cols-2">
                <li
                    v-for="step in completion.steps"
                    :key="step.key"
                    class="flex items-start gap-2"
                    :class="
                        step.done ? 'text-muted-foreground line-through' : ''
                    "
                >
                    <component
                        :is="step.done ? CircleCheck : Circle"
                        class="mt-0.5 size-4 shrink-0"
                        :class="step.done ? 'text-brand-ink' : ''"
                    />
                    <span>{{ step.label }}</span>
                    <span
                        v-if="!step.done"
                        class="ml-auto text-xs text-muted-foreground"
                    >
                        +{{ step.weight }} %
                    </span>
                </li>
            </ul>
        </Panel>

        <Panel title="Présentation">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
                <div class="sm:col-span-2">
                    <!-- Cover and photo, shown as they will appear on the profile. -->
                    <div class="relative">
                        <div
                            class="h-32 rounded-lg border bg-gradient-to-r from-brand/40 via-brand/20 to-muted bg-cover bg-center sm:h-40"
                            :style="
                                coverShown
                                    ? {
                                          backgroundImage: `url('${coverShown}')`,
                                      }
                                    : undefined
                            "
                            data-test="cover-preview"
                        />
                        <div class="absolute top-2 right-2 flex gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                size="sm"
                                class="shadow"
                                @click="coverInput?.click()"
                            >
                                <Camera class="size-4" />
                                {{
                                    coverShown
                                        ? 'Changer la couverture'
                                        : 'Ajouter une couverture'
                                }}
                            </Button>
                            <Button
                                v-if="coverShown"
                                type="button"
                                variant="secondary"
                                size="icon-sm"
                                class="shadow"
                                aria-label="Retirer la couverture"
                                title="Retirer la couverture"
                                @click="removeCover"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                        <div class="absolute -bottom-12 left-4">
                            <div class="relative">
                                <img
                                    v-if="avatarPreview"
                                    :src="avatarPreview"
                                    alt="Aperçu de la photo de profil"
                                    class="size-28 rounded-full border-4 border-card object-cover"
                                    data-test="avatar-preview"
                                />
                                <MemberAvatar
                                    v-else
                                    :name="user.name"
                                    :src="profile.avatar"
                                    size="xl"
                                    class="border-4 border-card"
                                />
                                <button
                                    type="button"
                                    class="absolute right-0 bottom-0 grid size-8 place-items-center rounded-full border bg-card text-foreground shadow hover:bg-accent"
                                    aria-label="Changer la photo de profil"
                                    title="Changer la photo de profil"
                                    @click="avatarInput?.click()"
                                >
                                    <Camera class="size-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <div
                        class="mt-14 flex flex-wrap items-center gap-x-3 gap-y-2"
                    >
                        <p class="text-xs text-muted-foreground">
                            Photo carrée et couverture large (format bandeau), 4
                            Mo au plus chacune.
                        </p>
                        <template v-if="imagesChanged">
                            <span
                                class="rounded-full bg-brand/20 px-2 py-0.5 text-xs font-medium text-brand-ink"
                                data-test="images-pending"
                            >
                                Aperçu — pas encore enregistré
                            </span>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="form.processing"
                            >
                                Enregistrer les photos
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="resetImages"
                            >
                                Annuler
                            </Button>
                        </template>
                    </div>
                    <p
                        v-if="imageError"
                        class="mt-1 text-xs text-destructive"
                        role="alert"
                    >
                        {{ imageError }}
                    </p>
                    <InputError :message="form.errors.avatar" />
                    <InputError :message="form.errors.cover" />
                    <input
                        id="avatar"
                        ref="avatarInput"
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        aria-label="Photo de profil"
                        @change="pickImage('avatar', $event)"
                    />
                    <input
                        id="cover"
                        ref="coverInput"
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        aria-label="Photo de couverture"
                        @change="pickImage('cover', $event)"
                    />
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
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="availability">Disponibilité</Label>
                    <SelectField
                        id="availability"
                        v-model="form.availability"
                        :options="availabilities"
                        placeholder="Ne rien afficher"
                    />
                    <InputError :message="form.errors.availability" />
                </div>

                <div class="grid gap-2">
                    <Label for="profession">Profession</Label>
                    <SelectField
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

                <div class="grid content-start gap-2">
                    <Label for="city">Ville</Label>
                    <CitySelect id="city" v-model="form.city" />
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

        <Panel title="Compétences">
            <ul v-if="skills.length" class="mb-4 flex flex-wrap gap-2">
                <li
                    v-for="item in skills"
                    :key="item.id"
                    class="flex items-center gap-1 rounded-full bg-brand-soft py-1 pr-1.5 pl-3 text-sm font-medium"
                >
                    {{ item.name }}
                    <button
                        type="button"
                        class="rounded-full p-0.5 hover:bg-black/10"
                        :aria-label="`Retirer ${item.name}`"
                        @click="removeSkill(item.id)"
                    >
                        <X class="size-3.5" />
                    </button>
                </li>
            </ul>
            <form class="flex gap-2" @submit.prevent="addSkill">
                <Input
                    v-model="skill.name"
                    required
                    maxlength="60"
                    placeholder="Ex. Échographie, Dermatoscopie, Gestion d’officine"
                    aria-label="Nouvelle compétence"
                />
                <Button type="submit" :disabled="skill.processing">
                    <Plus />
                    Ajouter
                </Button>
            </form>
            <InputError :message="skill.errors.name" class="mt-2" />
        </Panel>

        <Panel title="Expérience">
            <template #actions>
                <Button
                    v-if="!addingExperience"
                    size="sm"
                    data-test="newExperience"
                    @click="newExperience"
                >
                    <Plus />
                    Ajouter une expérience
                </Button>
            </template>

            <ul v-if="experiences.length" class="divide-y">
                <li
                    v-for="item in experiences"
                    :key="item.id"
                    class="flex items-start gap-1 py-3 first:pt-0"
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
                        class="ml-auto"
                        aria-label="Modifier l’expérience"
                        @click="editExperience(item)"
                    >
                        <Pencil class="size-4" />
                    </Button>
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
                    <DatePicker
                        id="exp-start"
                        v-model="experience.started_on"
                    />
                    <InputError :message="experience.errors.started_on" />
                </div>
                <div class="grid gap-2">
                    <Label for="exp-end">Fin (vide si en cours)</Label>
                    <DatePicker id="exp-end" v-model="experience.ended_on" />
                    <InputError :message="experience.errors.ended_on" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="exp-city">Ville</Label>
                    <CitySelect
                        id="exp-city"
                        v-model="experience.city"
                        placeholder="Choisir une ville…"
                    />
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
                        {{
                            experienceId
                                ? 'Enregistrer'
                                : 'Ajouter l’expérience'
                        }}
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
                    size="sm"
                    data-test="newEducation"
                    @click="newEducation"
                >
                    <Plus />
                    Ajouter une formation
                </Button>
            </template>

            <ul v-if="educations.length" class="divide-y">
                <li
                    v-for="item in educations"
                    :key="item.id"
                    class="flex items-start gap-1 py-3 first:pt-0"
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
                        class="ml-auto"
                        aria-label="Modifier la formation"
                        @click="editEducation(item)"
                    >
                        <Pencil class="size-4" />
                    </Button>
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
                    <SelectField
                        id="edu-start"
                        v-model="education.start_year"
                        :options="years"
                        placeholder="Année"
                    />
                    <InputError :message="education.errors.start_year" />
                </div>
                <div class="grid gap-2">
                    <Label for="edu-end">Année de fin</Label>
                    <SelectField
                        id="edu-end"
                        v-model="education.end_year"
                        :options="years"
                        placeholder="Année"
                    />
                    <InputError :message="education.errors.end_year" />
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <Button type="submit" :disabled="education.processing">
                        {{
                            educationId ? 'Enregistrer' : 'Ajouter la formation'
                        }}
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
