<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MapPin, Video } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { eventDate } from '@/lib/format';
import events from '@/routes/events';
import type { EventItem } from '@/types';

const props = defineProps<{ event: EventItem; attending?: boolean }>();

const date = computed(() => new Date(props.event.starts_at));
</script>

<template>
    <div class="flex items-start gap-3">
        <Link
            :href="events.show(event.id)"
            class="flex size-12 shrink-0 flex-col items-center justify-center rounded-lg border bg-card leading-none"
            aria-hidden="true"
            tabindex="-1"
        >
            <span class="text-[10px] font-semibold text-brand-ink uppercase">
                {{ date.toLocaleDateString('fr-FR', { month: 'short' }) }}
            </span>
            <span class="text-lg font-bold">{{ date.getDate() }}</span>
        </Link>
        <div class="min-w-0 flex-1">
            <Link
                :href="events.show(event.id)"
                class="font-semibold hover:underline"
            >
                {{ event.title }}
            </Link>
            <p class="text-sm text-muted-foreground">
                {{ eventDate(event.starts_at) }}
            </p>
            <p
                class="flex items-center gap-1 truncate text-sm text-muted-foreground"
            >
                <Video v-if="event.format === 'online'" class="size-3.5" />
                <MapPin v-else class="size-3.5" />
                {{
                    event.format === 'online'
                        ? 'En ligne'
                        : [event.location, event.city]
                              .filter(Boolean)
                              .join(', ')
                }}
            </p>
            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                <Badge v-if="event.cancelled" variant="destructive">
                    Annulé
                </Badge>
                <Badge v-else-if="attending" variant="secondary">
                    Vous participez
                </Badge>
                <Badge v-if="event.group" variant="outline">
                    {{ event.group.name }}
                </Badge>
                <span class="text-xs text-muted-foreground">
                    {{ event.attendees_count }} participant{{
                        event.attendees_count > 1 ? 's' : ''
                    }}
                    · par
                    {{ event.organization?.name ?? event.organizer.name }}
                </span>
            </div>
        </div>
    </div>
</template>
