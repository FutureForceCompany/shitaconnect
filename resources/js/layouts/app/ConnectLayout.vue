<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    BriefcaseBusiness,
    Building2,
    House,
    MessageSquare,
    Search,
    Users,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import MessageDock from '@/components/connect/MessageDock.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { feed, home } from '@/routes';
import jobs from '@/routes/jobs';
import messages from '@/routes/messages';
import network from '@/routes/network';
import notifications from '@/routes/notifications';
import organizations from '@/routes/organizations';
import search from '@/routes/search';

type NavEntry = {
    label: string;
    href: string;
    icon: LucideIcon;
    badge?: number;
    /** Shown in the phone tab bar (5 slots). */
    tab: boolean;
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const counters = computed(() => page.props.counters);

// Members waiting for verification only get the logo and the account menu.
const nav = computed<NavEntry[]>(() => {
    if (!counters.value) {
        return [];
    }

    return [
        { label: 'Accueil', href: feed().url, icon: House, tab: true },
        {
            label: 'Réseau',
            href: network.index().url,
            icon: Users,
            badge: counters.value.invitations,
            tab: true,
        },
        {
            label: 'Organismes',
            href: organizations.index().url,
            icon: Building2,
            tab: true,
        },
        {
            label: 'Offres',
            href: jobs.index().url,
            icon: BriefcaseBusiness,
            tab: true,
        },
        {
            label: 'Messages',
            href: messages.index().url,
            icon: MessageSquare,
            badge: counters.value.messages,
            tab: true,
        },
        {
            label: 'Notifications',
            href: notifications.index().url,
            icon: Bell,
            badge: counters.value.notifications,
            tab: false,
        },
    ];
});

const isActive = (href: string) =>
    page.url === href ||
    page.url.startsWith(`${href}/`) ||
    page.url.startsWith(`${href}?`);

const query = ref(
    page.url.startsWith('/search')
        ? (new URLSearchParams(page.url.split('?')[1] ?? '').get('q') ?? '')
        : '',
);

const submitSearch = () => {
    router.get(search.index().url, { q: query.value });
};
</script>

<template>
    <div class="flex min-h-svh flex-col">
        <header
            class="sticky top-0 z-40 border-b bg-card/95 pt-[env(safe-area-inset-top)] backdrop-blur"
        >
            <div
                class="mx-auto flex h-14 max-w-6xl items-center gap-3 px-3 sm:px-4"
            >
                <Link
                    :href="counters ? feed() : home()"
                    class="flex items-center"
                    aria-label="ShitaConnect, accueil"
                >
                    <AppLogo />
                </Link>

                <form
                    v-if="counters"
                    class="relative min-w-0 flex-1 md:max-w-xs"
                    role="search"
                    @submit.prevent="submitSearch"
                >
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="query"
                        type="search"
                        name="q"
                        placeholder="Rechercher un confrère, un organisme…"
                        aria-label="Rechercher"
                        class="h-9 w-full rounded-full border border-transparent bg-muted pr-3 pl-9 text-base outline-none placeholder:text-muted-foreground focus:border-ring focus:bg-background md:text-sm"
                    />
                </form>
                <div v-else class="flex-1" />

                <nav
                    v-if="nav.length"
                    class="ml-auto hidden h-full items-stretch md:flex"
                    aria-label="Navigation principale"
                >
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="relative flex w-20 flex-col items-center justify-center gap-0.5 border-b-2 text-xs transition-colors hover:text-foreground"
                        :class="
                            isActive(item.href)
                                ? 'border-brand text-foreground'
                                : 'border-transparent text-muted-foreground'
                        "
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                    >
                        <span class="relative">
                            <component :is="item.icon" class="size-5" />
                            <span
                                v-if="item.badge"
                                class="absolute -top-1.5 -right-2.5 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 font-semibold text-white"
                            >
                                {{ item.badge > 99 ? '99+' : item.badge }}
                            </span>
                        </span>
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Phone: notifications live in the top bar, the rest in the tab bar. -->
                <Link
                    v-if="counters"
                    :href="notifications.index()"
                    class="relative p-2 text-muted-foreground md:hidden"
                    aria-label="Notifications"
                >
                    <Bell class="size-5" />
                    <span
                        v-if="counters.notifications"
                        class="absolute top-0.5 right-0 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 font-semibold text-white"
                    >
                        {{ counters.notifications }}
                    </span>
                </Link>

                <DropdownMenu>
                    <DropdownMenuTrigger
                        class="rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label="Mon compte"
                    >
                        <MemberAvatar
                            :name="user.name"
                            :src="user.avatar"
                            size="sm"
                        />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-60">
                        <UserMenuContent :user="user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>

        <main
            class="mx-auto w-full max-w-6xl flex-1 px-3 py-4 pb-24 sm:px-4 md:py-6 md:pb-10"
        >
            <slot />
        </main>

        <nav
            v-if="nav.length"
            class="fixed inset-x-0 bottom-0 z-40 border-t bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
            aria-label="Navigation principale"
        >
            <div class="grid grid-cols-5">
                <Link
                    v-for="item in nav.filter((entry) => entry.tab)"
                    :key="item.href"
                    :href="item.href"
                    class="flex h-14 flex-col items-center justify-center gap-0.5 text-[11px]"
                    :class="
                        isActive(item.href)
                            ? 'font-semibold text-foreground'
                            : 'text-muted-foreground'
                    "
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                >
                    <span
                        class="relative rounded-full px-3 py-0.5"
                        :class="isActive(item.href) ? 'bg-brand/40' : ''"
                    >
                        <component :is="item.icon" class="size-5" />
                        <span
                            v-if="item.badge"
                            class="absolute -top-1 right-0 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 font-semibold text-white"
                        >
                            {{ item.badge > 99 ? '99+' : item.badge }}
                        </span>
                    </span>
                    {{ item.label }}
                </Link>
            </div>
        </nav>

        <MessageDock
            v-if="nav.length && !page.url.startsWith('/messages')"
            :me="{ name: user.name, avatar: user.avatar ?? null }"
        />

        <Toaster />
    </div>
</template>
