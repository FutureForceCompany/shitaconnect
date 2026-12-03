<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { feed } from '@/routes';
import members from '@/routes/members';
import type { Mention } from '@/types';

const props = defineProps<{
    text: string;
    mentions?: Mention[];
    /** Comment-sized text. */
    compact?: boolean;
}>();

const hashtag = '(?<![\\p{L}\\p{N}_])#[\\p{L}\\p{N}_]{2,50}';

// Splits the text so that #hashtags link to their feed and @mentions to
// the member's profile. Longer names first so "Dr Ali B" never wins over
// "Dr Ali Benali".
const parts = computed(() => {
    const names = [...(props.mentions ?? [])].sort(
        (a, b) => b.name.length - a.name.length,
    );
    const pattern = new RegExp(
        `(${[
            ...names.map(
                (mention) =>
                    '@' + mention.name.replace(/[.*+?^${}()|[\]\\/-]/g, '\\$&'),
            ),
            hashtag,
        ].join('|')})`,
        'gu',
    );

    return props.text
        .split(pattern)
        .filter(Boolean)
        .map((part) => ({
            text: part,
            tag: new RegExp(`^${hashtag}$`, 'u').test(part)
                ? part.slice(1).toLowerCase()
                : null,
            member: part.startsWith('@')
                ? (names.find((mention) => part === `@${mention.name}`)?.id ??
                  null)
                : null,
        }));
});
</script>

<template>
    <p
        class="break-words whitespace-pre-line"
        :class="compact ? 'text-sm' : 'text-[15px] leading-relaxed'"
    >
        <template v-for="(part, index) in parts" :key="index">
            <Link
                v-if="part.tag"
                :href="feed({ query: { tag: part.tag } })"
                class="font-medium text-brand-ink hover:underline"
            >
                {{ part.text }}
            </Link>
            <Link
                v-else-if="part.member"
                :href="members.show(part.member)"
                class="font-medium text-brand-ink hover:underline"
                data-test="mention"
            >
                {{ part.text }}
            </Link>
            <template v-else>{{ part.text }}</template>
        </template>
    </p>
</template>
