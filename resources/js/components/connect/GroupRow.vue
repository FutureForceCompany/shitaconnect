<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Lock, UsersRound } from '@lucide/vue';
import groups from '@/routes/groups';
import type { Group } from '@/types';

defineProps<{ group: Group }>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <Link
            :href="groups.show(group.slug)"
            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand-ink"
        >
            <UsersRound class="size-5" />
        </Link>
        <div class="min-w-40 flex-1">
            <Link
                :href="groups.show(group.slug)"
                class="block truncate font-semibold hover:underline"
            >
                {{ group.name }}
            </Link>
            <p class="line-clamp-1 text-sm text-muted-foreground">
                {{ group.description }}
            </p>
            <p class="flex items-center gap-1 text-xs text-muted-foreground">
                <Lock v-if="group.visibility === 'closed'" class="size-3" />
                {{ group.visibility === 'closed' ? 'Sur demande' : 'Ouvert' }}
                · {{ group.members_count }} membre{{
                    group.members_count > 1 ? 's' : ''
                }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex shrink-0 items-center gap-2">
            <slot />
        </div>
    </div>
</template>
