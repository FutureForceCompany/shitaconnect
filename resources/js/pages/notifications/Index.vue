<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { timeAgo } from '@/lib/format';
import type { Member } from '@/types';

defineProps<{
    notifications: {
        id: string;
        kind: string;
        message: string;
        url: string | null;
        actor: Member | null;
        read: boolean;
        created_at: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Notifications" />

    <div class="mx-auto max-w-2xl">
        <Panel title="Notifications">
            <ul v-if="notifications.length" class="-mx-4 -my-4 divide-y">
                <li v-for="item in notifications" :key="item.id">
                    <component
                        :is="item.url ? Link : 'div'"
                        :href="item.url ?? undefined"
                        class="flex items-center gap-3 px-4 py-3 hover:bg-muted"
                        :class="item.read ? '' : 'bg-brand-soft'"
                    >
                        <MemberAvatar
                            v-if="item.actor"
                            :name="item.actor.name"
                            :src="item.actor.avatar"
                        />
                        <AppLogoIcon v-else class="size-11 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm">{{ item.message }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ timeAgo(item.created_at) }}
                            </p>
                        </div>
                        <span
                            v-if="!item.read"
                            class="size-2 shrink-0 rounded-full bg-brand-ink"
                            aria-label="Non lue"
                        />
                    </component>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="Bell"
                title="Aucune notification"
                description="Invitations, réactions à vos publications et candidatures apparaîtront ici."
            />
        </Panel>
    </div>
</template>
