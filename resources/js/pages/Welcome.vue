<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    Building2,
    MessageSquare,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';

const features = [
    {
        icon: ShieldCheck,
        title: 'Un réseau fermé et vérifié',
        text: 'Chaque membre est un professionnel de santé dont le statut a été contrôlé. Rien n’est public.',
    },
    {
        icon: Users,
        title: 'Vos confrères, toutes professions',
        text: 'Médecins, pharmaciens, biologistes, infirmiers, dentistes, kinésithérapeutes, étudiants…',
    },
    {
        icon: Building2,
        title: 'Les organismes de santé',
        text: 'Hôpitaux, cliniques, laboratoires, pharmacies, facultés et ordres professionnels ont leur page.',
    },
    {
        icon: BriefcaseBusiness,
        title: 'Postes, gardes et remplacements',
        text: 'Des offres publiées uniquement par des établissements validés.',
    },
    {
        icon: MessageSquare,
        title: 'Échanges entre pairs',
        text: 'Publications, commentaires et messagerie privée avec votre réseau.',
    },
];
</script>

<template>
    <Head title="Le réseau des professionnels de santé" />

    <div class="flex min-h-svh flex-col bg-background">
        <header
            class="mx-auto flex w-full max-w-6xl items-center justify-between px-4 py-4"
        >
            <div class="flex items-center gap-2">
                <AppLogoIcon class="size-10" />
                <span
                    class="font-[family-name:var(--font-display)] text-xl leading-none"
                >
                    <span class="font-extrabold">SHITA</span
                    ><span class="font-semibold text-brand-ink">Connect</span>
                </span>
            </div>
            <Button variant="outline" as-child>
                <Link :href="login()">Se connecter</Link>
            </Button>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 pb-16">
            <section
                class="grid items-center gap-10 py-10 md:grid-cols-2 md:py-20"
            >
                <div>
                    <p
                        class="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-soft px-3 py-1 text-sm font-medium"
                    >
                        <ShieldCheck class="size-4 text-brand-ink" />
                        Réservé aux professionnels de santé
                    </p>
                    <h1
                        class="text-4xl leading-tight font-extrabold tracking-tight md:text-5xl"
                    >
                        Le réseau professionnel de la santé au Maroc
                    </h1>
                    <p class="mt-4 max-w-xl text-lg text-muted-foreground">
                        Retrouvez vos confrères, suivez les établissements,
                        partagez votre pratique et trouvez votre prochain poste
                        — entre professionnels vérifiés.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Button size="lg" as-child>
                            <Link :href="register()">Demander un accès</Link>
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link :href="login()">J’ai déjà un compte</Link>
                        </Button>
                    </div>
                    <p class="mt-4 text-sm text-muted-foreground">
                        Une marque de l’écosystème Shita Health Systems.
                    </p>
                </div>

                <ul class="grid gap-3">
                    <li
                        v-for="feature in features"
                        :key="feature.title"
                        class="flex gap-4 rounded-xl border bg-card p-4 shadow-xs"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand"
                        >
                            <component
                                :is="feature.icon"
                                class="size-5 text-primary-foreground"
                            />
                        </span>
                        <div>
                            <h2 class="font-semibold">{{ feature.title }}</h2>
                            <p class="text-sm text-muted-foreground">
                                {{ feature.text }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </main>

        <footer class="border-t py-6 text-center text-sm text-muted-foreground">
            © {{ new Date().getFullYear() }} Shita Health Systems
        </footer>
    </div>
</template>
