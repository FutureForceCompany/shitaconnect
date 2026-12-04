<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BriefcaseBusiness,
    CalendarDays,
    Stethoscope,
    Tag,
} from '@lucide/vue';
import type { PostSubject } from '@/types';

/** The event, job offer, classified or replacement a post announces. */
defineProps<{ subject: PostSubject }>();

const looks = {
    event: { icon: CalendarDays, label: 'Événement' },
    job: { icon: BriefcaseBusiness, label: 'Offre' },
    listing: { icon: Tag, label: 'Annonce' },
    replacement: { icon: Stethoscope, label: 'Remplacement' },
};
</script>

<template>
    <div class="px-4 pb-3">
        <Link
            :href="subject.url"
            class="group flex items-stretch overflow-hidden rounded-lg border bg-muted/40 transition-colors hover:border-brand hover:bg-brand-soft/60"
            data-test="post-subject"
        >
            <img
                v-if="subject.image"
                :src="subject.image"
                alt=""
                class="w-28 shrink-0 object-cover"
                loading="lazy"
            />
            <div
                v-else
                class="grid w-16 shrink-0 place-items-center bg-brand-soft text-brand-ink"
            >
                <component :is="looks[subject.kind].icon" class="size-6" />
            </div>
            <div class="grid min-w-0 flex-1 gap-0.5 p-3">
                <p
                    class="flex items-center gap-2 text-xs font-semibold tracking-wide text-brand-ink uppercase"
                >
                    {{ looks[subject.kind].label }}
                    <span
                        v-if="subject.closed"
                        class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium tracking-normal text-muted-foreground normal-case"
                    >
                        Clôturé
                    </span>
                </p>
                <p class="truncate font-semibold">{{ subject.title }}</p>
                <p
                    v-for="detail in subject.details"
                    :key="detail"
                    class="truncate text-sm text-muted-foreground"
                >
                    {{ detail }}
                </p>
                <p
                    class="mt-1 flex items-center gap-1 text-sm font-medium text-brand-ink"
                >
                    {{ subject.action }}
                    <ArrowRight
                        class="size-4 transition-transform group-hover:translate-x-0.5"
                    />
                </p>
            </div>
        </Link>
    </div>
</template>
