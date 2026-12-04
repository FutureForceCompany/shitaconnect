<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Award, Printer } from '@lucide/vue';
import AppLogoFull from '@/components/AppLogoFull.vue';
import { Button } from '@/components/ui/button';
import { dayDate } from '@/lib/format';
import routes from '@/routes/events';

defineProps<{
    certificate: {
        reference: string;
        member: string;
        profession: string;
        title: string;
        date: string;
        hours: number;
        city: string | null;
        organizer: string;
        issued_on: string;
    };
    eventId: number;
}>();

const print = () => window.print();
</script>

<template>
    <Head title="Attestation de participation" />

    <div class="mx-auto max-w-2xl space-y-4">
        <section
            class="rounded-xl border-2 border-brand bg-card p-8 text-center shadow-xs print:border print:shadow-none"
            data-test="certificate"
        >
            <AppLogoFull class="mx-auto h-8 w-auto" />
            <Award class="mx-auto mt-6 size-10 text-brand-ink" />
            <h1 class="mt-2 text-2xl font-bold">
                Attestation de participation
            </h1>
            <p class="mt-6 text-sm text-muted-foreground">
                L’organisateur atteste que
            </p>
            <p class="text-xl font-semibold">{{ certificate.member }}</p>
            <p class="text-sm text-muted-foreground">
                {{ certificate.profession }}
            </p>
            <p class="mt-4 text-sm text-muted-foreground">a participé à</p>
            <p class="text-lg font-semibold">« {{ certificate.title }} »</p>
            <p class="mt-2 text-sm">
                le {{ dayDate(certificate.date)
                }}<template v-if="certificate.city">
                    à {{ certificate.city }}</template
                >
                ·
                {{ certificate.hours.toLocaleString('fr-FR') }}
                heure{{ certificate.hours > 1 ? 's' : '' }} de formation
            </p>
            <p class="mt-6 text-sm">
                Organisateur :
                <span class="font-semibold">{{ certificate.organizer }}</span>
            </p>
            <p class="mt-6 text-xs text-muted-foreground">
                Présence confirmée par l’organisateur le
                {{ dayDate(certificate.issued_on) }} · Référence
                {{ certificate.reference }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                Document émis par l’organisateur via ShitaConnect. Il ne vaut
                pas validation par un ordre ou un organisme de formation
                continue.
            </p>
        </section>

        <div class="flex justify-center gap-2 print:hidden">
            <Button @click="print"><Printer class="size-4" /> Imprimer</Button>
            <Button variant="outline" as-child>
                <Link :href="routes.show(eventId)">Retour à l’événement</Link>
            </Button>
        </div>
    </div>
</template>
