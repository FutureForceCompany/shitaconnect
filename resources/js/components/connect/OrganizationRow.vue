<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Badge } from '@/components/ui/badge';
import organizations from '@/routes/organizations';
import type { Organization } from '@/types';

defineProps<{ organization: Organization }>();
</script>

<template>
    <div class="flex items-center gap-3">
        <Link :href="organizations.show(organization.slug)" class="shrink-0">
            <MemberAvatar
                :name="organization.name"
                :src="organization.logo"
                square
            />
        </Link>
        <div class="min-w-0 flex-1">
            <Link
                :href="organizations.show(organization.slug)"
                class="block truncate font-semibold hover:underline"
            >
                {{ organization.name }}
            </Link>
            <p class="truncate text-sm text-muted-foreground">
                {{
                    [organization.type, organization.city]
                        .filter(Boolean)
                        .join(' · ')
                }}
            </p>
            <Badge
                v-if="organization.status === 'pending'"
                variant="secondary"
                class="mt-1"
            >
                En attente de validation
            </Badge>
            <Badge
                v-else-if="organization.status === 'rejected'"
                variant="destructive"
                class="mt-1"
            >
                Refusée
            </Badge>
        </div>
        <div class="flex shrink-0 items-center gap-2"><slot /></div>
    </div>
</template>
