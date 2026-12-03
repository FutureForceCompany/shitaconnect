<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Users } from '@lucide/vue';
import { reactive } from 'vue';
import AdminNav from '@/components/connect/AdminNav.vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Pager from '@/components/connect/Pager.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import routes from '@/routes/admin/members';
import memberRoutes from '@/routes/members';
import type { Member, Option } from '@/types';

type Status = 'pending' | 'approved' | 'rejected' | 'suspended';

const props = defineProps<{
    members: (Member & {
        email: string;
        license_number: string | null;
        status: Status;
        status_label: string;
        status_reason: string | null;
        is_admin: boolean;
        registered_at: string | null;
    })[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    statuses: Option[];
    filters: { status: string | null; q: string };
}>();

const filters = reactive({
    status: props.filters.status ?? '',
    q: props.filters.q,
});

const apply = () =>
    router.get(routes.index().url, filters, { preserveState: true });

const options = { preserveScroll: true };

const suspend = (id: number) => {
    const reason = prompt('Motif de la suspension (communiqué au membre) :');

    if (reason?.trim()) {
        router.patch(routes.suspend(id).url, { reason }, options);
    }
};

const reinstate = (id: number, name: string) => {
    if (confirm(`Rétablir l’accès de ${name} ?`)) {
        router.patch(routes.reinstate(id).url, {}, options);
    }
};
</script>

<template>
    <Head title="Membres" />

    <div class="mx-auto max-w-4xl space-y-4">
        <h1 class="text-xl font-bold">Administration</h1>
        <AdminNav />

        <Panel>
            <form
                class="mb-4 grid gap-2 sm:grid-cols-[1fr_14rem_auto]"
                role="search"
                @submit.prevent="apply"
            >
                <Input
                    v-model="filters.q"
                    type="search"
                    placeholder="Nom, e-mail ou n° d’inscription"
                    aria-label="Rechercher un membre"
                />
                <NativeSelect
                    v-model="filters.status"
                    :options="statuses"
                    placeholder="Tous les statuts"
                    aria-label="Statut"
                    @change="apply"
                />
                <Button type="submit" variant="outline">Filtrer</Button>
            </form>

            <ul v-if="members.length" class="divide-y">
                <li
                    v-for="member in members"
                    :key="member.id"
                    class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-start"
                >
                    <MemberAvatar :name="member.name" :src="member.avatar" />
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="flex flex-wrap items-center gap-2">
                            <Link
                                v-if="member.status === 'approved'"
                                :href="memberRoutes.show(member.id)"
                                class="text-base font-semibold hover:underline"
                            >
                                {{ member.name }}
                            </Link>
                            <span v-else class="text-base font-semibold">
                                {{ member.name }}
                            </span>
                            <Badge
                                :variant="
                                    member.status === 'approved'
                                        ? 'secondary'
                                        : member.status === 'pending'
                                          ? 'outline'
                                          : 'destructive'
                                "
                            >
                                {{ member.status_label }}
                            </Badge>
                            <Badge v-if="member.is_admin">Admin</Badge>
                        </p>
                        <p>
                            {{
                                [
                                    member.profession,
                                    member.specialty,
                                    member.city,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ member.email }} · N°
                            <span class="font-mono">
                                {{ member.license_number || 'non fourni' }}
                            </span>
                        </p>
                        <p
                            v-if="member.status_reason"
                            class="text-muted-foreground"
                        >
                            Motif : {{ member.status_reason }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <Button
                            v-if="
                                member.status === 'approved' && !member.is_admin
                            "
                            size="sm"
                            variant="outline"
                            @click="suspend(member.id)"
                        >
                            Suspendre
                        </Button>
                        <Button
                            v-if="
                                member.status === 'suspended' ||
                                member.status === 'rejected'
                            "
                            size="sm"
                            @click="reinstate(member.id, member.name)"
                        >
                            Rétablir l’accès
                        </Button>
                    </div>
                </li>
            </ul>
            <EmptyState v-else :icon="Users" title="Aucun membre trouvé" />
        </Panel>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
