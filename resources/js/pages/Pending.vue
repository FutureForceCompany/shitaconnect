<script setup lang="ts">
import CitySelect from '@/components/connect/CitySelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Clock, ShieldX } from '@lucide/vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { logout } from '@/routes';
import { update } from '@/routes/pending';
import type { Option } from '@/types';

const props = defineProps<{
    status: 'pending' | 'rejected' | 'suspended' | 'approved';
    rejectionReason: string | null;
    profession: string;
    licenseNumber: string | null;
    hasProof: boolean;
    form: {
        profession: string;
        specialty: string | null;
        license_number: string | null;
        city: string | null;
    };
    professions: Option[];
}>();

const form = useForm<{
    profession: string;
    specialty: string;
    license_number: string;
    city: string;
    proof: File | null;
}>({
    proof: null,
    profession: props.form.profession,
    specialty: props.form.specialty ?? '',
    license_number: props.form.license_number ?? '',
    city: props.form.city ?? '',
});

// Files cannot travel in a real PATCH body: the method is spoofed.
const submit = () =>
    form
        .transform((data) => ({ ...data, _method: 'patch' }))
        .post(update().url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => form.reset('proof'),
        });
</script>

<template>
    <Head title="Vérification du compte" />

    <div
        class="mx-auto mt-6 max-w-xl rounded-xl border bg-card p-6 text-center shadow-xs sm:p-10"
    >
        <template v-if="status === 'pending'">
            <Clock class="mx-auto size-12 text-brand-ink" />
            <h1 class="mt-4 text-xl font-bold">
                Votre demande est en cours de vérification
            </h1>
            <p class="mt-2 text-muted-foreground">
                ShitaConnect est réservé aux professionnels de santé. Notre
                équipe vérifie votre statut avant d’ouvrir votre accès. Vous
                recevrez une notification dès que votre compte sera validé.
            </p>
            <dl
                class="mx-auto mt-6 max-w-sm space-y-2 rounded-lg bg-muted p-4 text-left text-sm"
            >
                <div class="flex justify-between gap-4">
                    <dt class="text-muted-foreground">Profession déclarée</dt>
                    <dd class="font-medium">{{ profession }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-muted-foreground">N° d’inscription</dt>
                    <dd class="font-medium">{{ licenseNumber || '—' }}</dd>
                </div>
            </dl>
        </template>

        <template v-else>
            <ShieldX class="mx-auto size-12 text-destructive" />
            <h1 class="mt-4 text-xl font-bold">
                {{
                    status === 'suspended'
                        ? 'Votre compte est suspendu'
                        : 'Votre demande n’a pas été acceptée'
                }}
            </h1>
            <p v-if="rejectionReason" class="mt-2 text-muted-foreground">
                Motif : {{ rejectionReason }}
            </p>
            <p class="mt-2 text-muted-foreground">
                Si vous pensez qu’il s’agit d’une erreur, contactez l’équipe
                Shita.
            </p>
        </template>

        <form
            v-if="status !== 'suspended'"
            class="mt-6 grid gap-4 border-t pt-6 text-left sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <p class="text-sm font-semibold sm:col-span-2">
                {{
                    status === 'rejected'
                        ? 'Corriger mes informations et renvoyer ma demande'
                        : 'Une erreur ? Corrigez vos informations'
                }}
            </p>
            <div class="grid gap-2">
                <Label for="profession">Profession</Label>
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
                <Label for="license">N° d’inscription à l’ordre</Label>
                <Input id="license" v-model="form.license_number" />
                <InputError :message="form.errors.license_number" />
            </div>
            <div class="grid gap-2">
                <Label for="city">Ville</Label>
                <CitySelect id="city" v-model="form.city" required />
                <InputError :message="form.errors.city" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="proof">Pièce justificative</Label>
                <p class="text-xs text-muted-foreground">
                    {{
                        hasProof
                            ? 'Une pièce est déjà jointe à votre demande. En envoyer une nouvelle la remplace.'
                            : 'Carte professionnelle, attestation de l’Ordre ou diplôme (PDF ou photo, 5 Mo au plus). Vue uniquement par l’équipe Shita, supprimée après vérification.'
                    }}
                </p>
                <input
                    id="proof"
                    type="file"
                    accept="application/pdf,image/jpeg,image/png,image/webp"
                    class="text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5"
                    @change="
                        form.proof =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
                />
                <InputError :message="form.errors.proof" />
            </div>
            <div class="sm:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    {{
                        status === 'rejected'
                            ? 'Renvoyer ma demande'
                            : 'Mettre à jour'
                    }}
                </Button>
            </div>
        </form>

        <Button variant="outline" class="mt-6" as-child>
            <Link :href="logout()" as="button">Se déconnecter</Link>
        </Button>
    </div>
</template>
