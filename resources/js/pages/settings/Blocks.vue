<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import blocks from '@/routes/blocks';
import type { Member } from '@/types';

defineProps<{ members: Member[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Membres bloqués', href: blocks.index() }],
    },
});

const unblock = (member: Member) =>
    router.delete(blocks.destroy(member.id).url, { preserveScroll: true });
</script>

<template>
    <Head title="Membres bloqués" />

    <h1 class="sr-only">Membres bloqués</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Membres bloqués"
            description="Un membre bloqué ne voit plus votre profil ni vos publications, et ne peut plus vous inviter, vous mentionner ou vous écrire. Il n’en est pas informé."
        />

        <ul v-if="members.length" class="divide-y rounded-lg border">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex items-center gap-3 p-3"
            >
                <MemberAvatar
                    :name="member.name"
                    :src="member.avatar"
                    size="sm"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">
                        {{ member.name }}
                    </p>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ member.headline || member.profession }}
                    </p>
                </div>
                <Button variant="outline" size="sm" @click="unblock(member)">
                    Débloquer
                </Button>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            Vous n’avez bloqué aucun membre.
        </p>
    </div>
</template>
