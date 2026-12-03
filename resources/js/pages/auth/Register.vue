<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';
import type { Option } from '@/types';

defineProps<{
    passwordRules: string;
    professions: Option[];
}>();

defineOptions({
    layout: {
        title: 'Demander un accès',
        description:
            'ShitaConnect est réservé aux professionnels de santé. Chaque inscription est vérifiée.',
    },
});

const profession = ref('');
</script>

<template>
    <Head title="Inscription" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="name">Nom complet</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    autocomplete="name"
                    name="name"
                    placeholder="Dr Prénom Nom"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Adresse e-mail</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    name="email"
                    placeholder="vous@exemple.ma"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="profession">Profession</Label>
                    <select
                        id="profession"
                        v-model="profession"
                        name="profession"
                        required
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-card"
                    >
                        <option value="" disabled>Choisir…</option>
                        <option
                            v-for="option in professions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="errors.profession" />
                </div>

                <div class="grid gap-2">
                    <Label for="specialty">Spécialité</Label>
                    <Input
                        id="specialty"
                        type="text"
                        name="specialty"
                        placeholder="Facultatif"
                    />
                    <InputError :message="errors.specialty" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="license_number">
                        N° INPE ou d’inscription à l’Ordre
                    </Label>
                    <Input
                        id="license_number"
                        type="text"
                        name="license_number"
                        :required="profession !== 'student'"
                        aria-describedby="license-help"
                    />
                    <InputError :message="errors.license_number" />
                </div>

                <div class="grid gap-2">
                    <Label for="city">Ville d’exercice</Label>
                    <Input
                        id="city"
                        type="text"
                        name="city"
                        required
                        autocomplete="address-level2"
                    />
                    <InputError :message="errors.city" />
                </div>
            </div>

            <p
                id="license-help"
                class="flex gap-2 rounded-lg bg-brand-soft p-3 text-sm"
            >
                <ShieldCheck class="mt-0.5 size-4 shrink-0 text-brand-ink" />
                <span>
                    Ce numéro sert uniquement à vérifier votre statut. Il n’est
                    jamais affiché sur votre profil.
                    <template v-if="profession === 'student'">
                        Étudiants : laissez ce champ vide, un justificatif vous
                        sera demandé.
                    </template>
                </span>
            </p>

            <div class="grid gap-2">
                <Label for="proof">Pièce justificative (facultatif)</Label>
                <input
                    id="proof"
                    type="file"
                    name="proof"
                    accept="application/pdf,image/jpeg,image/png,image/webp"
                    aria-describedby="proof-help"
                    class="w-full min-w-0 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5"
                />
                <p id="proof-help" class="text-xs text-muted-foreground">
                    Carte professionnelle, attestation d’inscription à l’Ordre
                    ou diplôme (PDF ou photo, 5 Mo au plus). Elle accélère la
                    vérification, n’est vue que par l’équipe Shita et est
                    supprimée une fois votre compte vérifié.
                </p>
                <InputError :message="errors.proof" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Mot de passe</Label>
                <PasswordInput
                    id="password"
                    required
                    autocomplete="new-password"
                    name="password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">
                    Confirmer le mot de passe
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    autocomplete="new-password"
                    name="password_confirmation"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Envoyer ma demande
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Déjà membre ?
            <TextLink :href="login()" class="underline underline-offset-4">
                Se connecter
            </TextLink>
        </div>
    </Form>
</template>
