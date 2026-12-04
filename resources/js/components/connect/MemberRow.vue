<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BadgeCheck } from '@lucide/vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import members from '@/routes/members';
import type { Member } from '@/types';

defineProps<{ member: Member }>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <Link :href="members.show(member.id)" class="shrink-0">
            <MemberAvatar :name="member.name" :src="member.avatar" />
        </Link>
        <div class="min-w-40 flex-1">
            <Link
                :href="members.show(member.id)"
                class="flex items-center gap-1 font-semibold hover:underline"
            >
                <span class="truncate">{{ member.name }}</span>
                <BadgeCheck
                    class="size-4 shrink-0 text-brand-ink"
                    aria-label="Professionnel vérifié"
                />
            </Link>
            <p class="truncate text-sm text-muted-foreground">
                {{ member.headline || member.profession }}
            </p>
            <p class="truncate text-xs text-muted-foreground">
                {{
                    [member.specialty, member.city].filter(Boolean).join(' · ')
                }}
            </p>
        </div>
        <div
            v-if="$slots.default"
            class="ml-14 flex shrink-0 items-center gap-2 sm:ml-0"
        >
            <slot />
        </div>
    </div>
</template>
