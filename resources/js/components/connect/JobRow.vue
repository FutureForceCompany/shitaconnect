<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { timeAgo } from '@/lib/format';
import jobs from '@/routes/jobs';
import type { Job } from '@/types';

withDefaults(defineProps<{ job: Job; showOrganization?: boolean }>(), {
    showOrganization: true,
});
</script>

<template>
    <div class="flex items-start gap-3">
        <MemberAvatar
            v-if="showOrganization"
            :name="job.organization.name"
            :src="job.organization.logo"
            square
        />
        <div class="min-w-0 flex-1">
            <Link
                :href="jobs.show(job.id)"
                class="font-semibold hover:underline"
            >
                {{ job.title }}
            </Link>
            <p class="truncate text-sm">
                {{
                    [showOrganization ? job.organization.name : null, job.city]
                        .filter(Boolean)
                        .join(' · ')
                }}
            </p>
            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                <Badge variant="secondary">{{ job.contract_type }}</Badge>
                <Badge v-if="job.profession" variant="outline">
                    {{ job.profession }}
                </Badge>
                <Badge v-if="!job.is_open" variant="destructive">
                    Clôturée
                </Badge>
                <span class="text-xs text-muted-foreground">
                    {{ timeAgo(job.created_at) }}
                </span>
            </div>
        </div>
    </div>
</template>
