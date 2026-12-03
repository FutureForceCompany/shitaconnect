<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Clock, ShieldX } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';

defineProps<{
    status: 'pending' | 'rejected' | 'suspended' | 'approved';
    rejectionReason: string | null;
    profession: string;
    licenseNumber: string | null;
}>();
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

        <Button variant="outline" class="mt-6" as-child>
            <Link :href="logout()" as="button">Se déconnecter</Link>
        </Button>
    </div>
</template>
