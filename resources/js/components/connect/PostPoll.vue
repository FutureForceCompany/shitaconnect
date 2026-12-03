<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { timeAgo } from '@/lib/format';
import polls from '@/routes/polls';
import type { Poll } from '@/types';

const props = defineProps<{ poll: Poll }>();

const vote = (optionId: number) => {
    if (!props.poll.closed && optionId !== props.poll.voted_option_id) {
        router.post(
            polls.vote(props.poll.id).url,
            { option_id: optionId },
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <div class="space-y-2 px-4 pb-3" data-test="poll">
        <button
            v-for="option in poll.options"
            :key="option.id"
            type="button"
            class="relative block w-full overflow-hidden rounded-lg border px-3 py-2 text-left text-sm"
            :class="[
                poll.closed ? 'cursor-default' : 'hover:border-brand',
                option.id === poll.voted_option_id
                    ? 'border-brand font-semibold'
                    : '',
            ]"
            :disabled="poll.closed"
            :aria-pressed="option.id === poll.voted_option_id"
            @click="vote(option.id)"
        >
            <span
                v-if="poll.show_results"
                class="absolute inset-y-0 left-0 bg-brand-soft"
                :style="{ width: `${option.percent ?? 0}%` }"
            />
            <span class="relative flex items-center gap-2">
                <span class="min-w-0 flex-1 break-words">
                    {{ option.label }}
                </span>
                <Check
                    v-if="option.id === poll.voted_option_id"
                    class="size-4 shrink-0 text-brand-ink"
                />
                <span v-if="poll.show_results" class="shrink-0 tabular-nums">
                    {{ option.percent ?? 0 }} %
                </span>
            </span>
        </button>
        <p class="text-xs text-muted-foreground">
            {{ poll.total }} vote{{ poll.total > 1 ? 's' : '' }} ·
            <template v-if="poll.closed">Sondage clos</template>
            <template v-else>
                se termine {{ timeAgo(poll.closes_at) }}
                <template v-if="!poll.show_results">
                    · votez pour voir les résultats
                </template>
            </template>
        </p>
    </div>
</template>
