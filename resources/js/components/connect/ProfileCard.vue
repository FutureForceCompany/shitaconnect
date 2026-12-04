<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bookmark,
    BriefcaseBusiness,
    BadgeCheck,
    Building2,
    CalendarRange,
    MapPinned,
    MessagesSquare,
    QrCode,
    Store,
    Plus,
    CalendarDays,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import CompletionMeter from '@/components/connect/CompletionMeter.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { directory } from '@/routes';
import advice from '@/routes/advice';
import events from '@/routes/events';
import listings from '@/routes/listings';
import replacements from '@/routes/replacements';
import groups from '@/routes/groups';
import jobs from '@/routes/jobs';
import me from '@/routes/me';
import members from '@/routes/members';
import network from '@/routes/network';
import organizations from '@/routes/organizations';
import saved from '@/routes/saved';
import type { Sidebar } from '@/types';

defineProps<{
    stats: Sidebar['stats'];
    completion: Sidebar['completion'];
    pages: Sidebar['pages'];
}>();

const user = computed(() => usePage().props.auth.user);
</script>

<template>
    <div class="space-y-3">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div
                class="h-14 bg-brand bg-cover bg-center"
                :style="
                    user.cover
                        ? { backgroundImage: `url('${user.cover}')` }
                        : undefined
                "
            />
            <div class="-mt-8 px-4 pb-4 text-center">
                <Link :href="members.show(user.id)">
                    <MemberAvatar
                        :name="user.name"
                        :src="user.avatar"
                        size="lg"
                        class="ring-4 ring-card"
                    />
                </Link>
                <Link
                    :href="members.show(user.id)"
                    class="mt-2 block font-semibold hover:underline"
                >
                    {{ user.name }}
                    <BadgeCheck
                        class="inline size-4 text-brand-ink"
                        aria-label="Professionnel vérifié"
                    />
                </Link>
                <p class="text-sm text-muted-foreground">
                    <template v-if="user.headline">
                        {{ user.headline }}
                    </template>
                    <Link v-else :href="me.edit()" class="hover:underline">
                        Complétez votre profil
                    </Link>
                </p>
            </div>
            <Link
                v-if="completion.percent < 100"
                :href="me.edit()"
                class="block border-t px-4 py-3 text-left hover:bg-muted"
                data-test="completion"
            >
                <span class="flex justify-between text-xs">
                    <span class="font-medium">Profil complété</span>
                    <span class="font-semibold text-brand-ink">
                        {{ completion.percent }} %
                    </span>
                </span>
                <CompletionMeter :percent="completion.percent" class="mt-1.5" />
                <span class="mt-1.5 block text-xs text-muted-foreground">
                    À faire : {{ completion.next }}
                </span>
            </Link>
            <dl class="border-t px-4 py-3 text-sm">
                <Link
                    :href="network.index()"
                    class="flex justify-between py-1 hover:underline"
                >
                    <dt class="text-muted-foreground">Relations</dt>
                    <dd class="font-semibold text-brand-ink">
                        {{ stats.connections }}
                    </dd>
                </Link>
                <Link
                    :href="me.views()"
                    class="flex justify-between py-1 hover:underline"
                >
                    <dt class="text-muted-foreground">Vues du profil</dt>
                    <dd class="font-semibold text-brand-ink">
                        {{ stats.profile_views }}
                    </dd>
                </Link>
                <Link
                    :href="members.show(user.id)"
                    class="flex justify-between py-1 hover:underline"
                >
                    <dt class="text-muted-foreground">Publications</dt>
                    <dd class="font-semibold text-brand-ink">
                        {{ stats.posts }}
                    </dd>
                </Link>
            </dl>
        </section>

        <nav
            class="rounded-xl border bg-card p-2 text-sm shadow-xs"
            aria-label="Raccourcis"
        >
            <Link
                :href="saved.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <Bookmark class="size-4 text-muted-foreground" />
                Éléments enregistrés
                <span class="ml-auto text-xs text-muted-foreground">
                    {{ stats.saved || '' }}
                </span>
            </Link>
            <Link
                :href="groups.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <UsersRound class="size-4 text-muted-foreground" />
                Groupes
            </Link>
            <Link
                :href="events.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <CalendarDays class="size-4 text-muted-foreground" />
                Événements
            </Link>
            <Link
                :href="advice.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <MessagesSquare class="size-4 text-muted-foreground" />
                Avis entre confrères
            </Link>
            <Link
                :href="replacements.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <CalendarRange class="size-4 text-muted-foreground" />
                Remplacements et gardes
            </Link>
            <Link
                :href="listings.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <Store class="size-4 text-muted-foreground" />
                Annonces
            </Link>
            <Link
                :href="directory()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <MapPinned class="size-4 text-muted-foreground" />
                Annuaire sur carte
            </Link>
            <Link
                :href="me.card()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <QrCode class="size-4 text-muted-foreground" />
                Ma carte QR
            </Link>
            <Link
                :href="jobs.mine()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <BriefcaseBusiness class="size-4 text-muted-foreground" />
                Mes candidatures
            </Link>
            <Link
                :href="organizations.index()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <Building2 class="size-4 text-muted-foreground" />
                Organismes
            </Link>
        </nav>

        <nav
            class="rounded-xl border bg-card p-2 text-sm shadow-xs"
            aria-label="Mes pages"
        >
            <p class="px-2 py-1 text-xs font-semibold text-muted-foreground">
                Mes pages
            </p>
            <Link
                v-for="page in pages"
                :key="page.slug"
                :href="organizations.show(page.slug)"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted"
            >
                <Building2 class="size-4 shrink-0 text-muted-foreground" />
                <span class="truncate">{{ page.name }}</span>
            </Link>
            <Link
                :href="organizations.create()"
                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-brand-ink hover:bg-muted"
            >
                <Plus class="size-4 shrink-0" />
                {{
                    pages.length
                        ? 'Créer une autre page'
                        : 'Créer la page de mon cabinet'
                }}
            </Link>
        </nav>
    </div>
</template>
