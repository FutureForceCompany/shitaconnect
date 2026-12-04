<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bookmark,
    CalendarDays,
    CalendarRange,
    LogOut,
    MapPinned,
    MessagesSquare,
    QrCode,
    Settings,
    ShieldCheck,
    Store,
    UserRound,
    UsersRound,
} from '@lucide/vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { directory, logout } from '@/routes';
import advice from '@/routes/advice';
import listings from '@/routes/listings';
import me from '@/routes/me';
import replacements from '@/routes/replacements';
import events from '@/routes/events';
import groups from '@/routes/groups';
import saved from '@/routes/saved';
import verifications from '@/routes/admin/verifications';
import members from '@/routes/members';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();

const page = usePage();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="members.show(user.id)"
            >
                <UserRound class="mr-2 h-4 w-4" />
                Mon profil
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="groups.index()">
                <UsersRound class="mr-2 h-4 w-4" />
                Groupes
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="events.index()">
                <CalendarDays class="mr-2 h-4 w-4" />
                Événements
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="advice.index()">
                <MessagesSquare class="mr-2 h-4 w-4" />
                Avis entre confrères
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="replacements.index()"
            >
                <CalendarRange class="mr-2 h-4 w-4" />
                Remplacements et gardes
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="listings.index()">
                <Store class="mr-2 h-4 w-4" />
                Annonces
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="directory()">
                <MapPinned class="mr-2 h-4 w-4" />
                Annuaire
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="me.card()">
                <QrCode class="mr-2 h-4 w-4" />
                Ma carte QR
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="user.status === 'approved'" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="saved.index()">
                <Bookmark class="mr-2 h-4 w-4" />
                Éléments enregistrés
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem
            v-if="user.is_admin && user.status === 'approved'"
            :as-child="true"
        >
            <Link
                class="block w-full cursor-pointer"
                :href="verifications.index()"
            >
                <ShieldCheck class="mr-2 h-4 w-4" />
                Administration
                <span
                    v-if="page.props.counters?.moderation"
                    class="ml-auto rounded-full bg-brand px-1.5 text-xs font-semibold text-black"
                >
                    {{ page.props.counters.moderation }}
                </span>
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
                <Settings class="mr-2 h-4 w-4" />
                Paramètres du compte
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            Se déconnecter
        </Link>
    </DropdownMenuItem>
</template>
