<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import AdminNav from '@/components/connect/AdminNav.vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/format';
import memberRoutes from '@/routes/admin/members';
import organizationRoutes from '@/routes/admin/organizations';
import type { Member, Organization } from '@/types';

defineProps<{
    members: (Member & {
        email: string;
        email_verified: boolean;
        phone: string | null;
        license_number: string | null;
        has_proof: boolean;
        registered_at: string | null;
    })[];
    organizations: (Organization & {
        address: string | null;
        website: string | null;
        phone: string | null;
        description: string | null;
        requested_by: Member[];
    })[];
    counts: { approved_members: number; approved_organizations: number };
}>();

const options = { preserveScroll: true };

const approveMember = (id: number) =>
    router.patch(memberRoutes.approve(id).url, {}, options);

const rejectMember = (id: number) => {
    const reason = prompt('Motif du refus (communiqué au demandeur) :');

    if (reason?.trim()) {
        router.patch(memberRoutes.reject(id).url, { reason }, options);
    }
};

const approveOrganization = (slug: string) =>
    router.patch(organizationRoutes.approve(slug).url, {}, options);

const rejectOrganization = (slug: string) => {
    if (confirm('Refuser cette page ?')) {
        router.patch(organizationRoutes.reject(slug).url, {}, options);
    }
};
</script>

<template>
    <Head title="Vérifications" />

    <div class="mx-auto max-w-4xl space-y-4">
        <div>
            <h1 class="text-xl font-bold">Administration</h1>
            <p class="text-sm text-muted-foreground">
                {{ counts.approved_members }} membres vérifiés ·
                {{ counts.approved_organizations }} organismes validés
            </p>
        </div>
        <AdminNav />

        <Panel :title="`Demandes d’adhésion (${members.length})`">
            <ul v-if="members.length" class="divide-y">
                <li
                    v-for="member in members"
                    :key="member.id"
                    class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-start"
                >
                    <MemberAvatar :name="member.name" :src="member.avatar" />
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="text-base font-semibold">{{ member.name }}</p>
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
                        <p class="mt-1">
                            N° d’inscription :
                            <span class="font-mono font-semibold">
                                {{ member.license_number || 'non fourni' }}
                            </span>
                        </p>
                        <p>
                            <a
                                v-if="member.has_proof"
                                :href="memberRoutes.proof(member.id).url"
                                target="_blank"
                                rel="noopener"
                                class="font-medium text-brand-ink hover:underline"
                            >
                                Voir la pièce justificative
                            </a>
                            <span v-else class="text-muted-foreground">
                                Aucune pièce justificative
                            </span>
                        </p>
                        <p class="text-muted-foreground">
                            {{ member.email }}
                            <Badge
                                :variant="
                                    member.email_verified
                                        ? 'secondary'
                                        : 'destructive'
                                "
                                class="ml-1"
                            >
                                {{
                                    member.email_verified
                                        ? 'e-mail confirmé'
                                        : 'e-mail non confirmé'
                                }}
                            </Badge>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Inscrit {{ timeAgo(member.registered_at) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <Button size="sm" @click="approveMember(member.id)">
                            Valider
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="rejectMember(member.id)"
                        >
                            Refuser
                        </Button>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="ShieldCheck"
                title="Aucune demande en attente"
            />
        </Panel>

        <Panel :title="`Pages d’organismes (${organizations.length})`">
            <ul v-if="organizations.length" class="divide-y">
                <li
                    v-for="organization in organizations"
                    :key="organization.id"
                    class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-start"
                >
                    <MemberAvatar
                        :name="organization.name"
                        :src="organization.logo"
                        square
                    />
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="text-base font-semibold">
                            {{ organization.name }}
                        </p>
                        <p>
                            {{
                                [
                                    organization.type,
                                    organization.address,
                                    organization.city,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p v-if="organization.website || organization.phone">
                            {{
                                [organization.website, organization.phone]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="text-muted-foreground">
                            Demandée par
                            {{
                                organization.requested_by
                                    .map(
                                        (member) =>
                                            `${member.name} (${member.profession})`,
                                    )
                                    .join(', ') || '—'
                            }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <Button
                            size="sm"
                            @click="approveOrganization(organization.slug)"
                        >
                            Valider
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="rejectOrganization(organization.slug)"
                        >
                            Refuser
                        </Button>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="ShieldCheck"
                title="Aucune page en attente"
            />
        </Panel>
    </div>
</template>
