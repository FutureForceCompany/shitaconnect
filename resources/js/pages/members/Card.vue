<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Printer, Share2 } from '@lucide/vue';
import QRCode from 'qrcode';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import AppLogoFull from '@/components/AppLogoFull.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import members from '@/routes/members';

const user = computed(() => usePage().props.auth.user);
const qr = ref('');
const link = ref('');

onMounted(async () => {
    link.value = window.location.origin + members.show(user.value.id).url;
    qr.value = await QRCode.toDataURL(link.value, {
        width: 480,
        margin: 1,
        color: { dark: '#0b1a2e', light: '#ffffff' },
    });
});

const share = async () => {
    try {
        if (navigator.share) {
            await navigator.share({ title: user.value.name, url: link.value });
        } else {
            await navigator.clipboard.writeText(link.value);
            toast.success('Lien copié.');
        }
    } catch {
        // Share sheet dismissed.
    }
};

const print = () => window.print();
</script>

<template>
    <Head title="Ma carte" />

    <div class="mx-auto max-w-sm space-y-4">
        <section
            class="overflow-hidden rounded-2xl border bg-card text-center shadow-sm print:border-0 print:shadow-none"
            data-test="card"
        >
            <div class="h-16 bg-brand" />
            <div class="-mt-10 px-6 pb-6">
                <MemberAvatar
                    :name="user.name"
                    :src="user.avatar"
                    size="xl"
                    class="mx-auto ring-4 ring-card"
                />
                <h1 class="mt-3 text-xl font-bold">{{ user.name }}</h1>
                <p
                    class="flex items-center justify-center gap-1 text-sm font-medium text-brand-ink"
                >
                    <BadgeCheck class="size-4" /> Professionnel de santé vérifié
                </p>
                <p
                    v-if="user.headline"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ user.headline }}
                </p>
                <img
                    v-if="qr"
                    :src="qr"
                    alt="Code QR menant à mon profil ShitaConnect"
                    class="mx-auto mt-4 size-56 rounded-lg border bg-white p-2"
                    data-test="qr"
                />
                <p class="mt-3 text-xs text-muted-foreground">
                    Un confrère membre scanne ce code pour ouvrir votre profil
                    et se connecter à vous.
                </p>
                <AppLogoFull class="mx-auto mt-4 h-7 w-auto" />
            </div>
        </section>

        <div class="flex justify-center gap-2 print:hidden">
            <Button @click="share"><Share2 class="size-4" /> Partager</Button>
            <Button variant="outline" @click="print">
                <Printer class="size-4" /> Imprimer
            </Button>
        </div>
    </div>
</template>
