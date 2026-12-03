<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import {
    members as suggestMembers,
    tags as suggestTags,
} from '@/routes/suggest';
import type { Mention } from '@/types';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    /** One-line rounded field (comments) instead of a text area. */
    pill?: boolean;
    /** Members already mentioned in the text being edited. */
    initialMentions?: Mention[];
}>();

const text = defineModel<string>({ default: '' });
/** Ids of the members whose "@Name" is still in the text. */
const mentions = defineModel<number[]>('mentions', { default: () => [] });

type Suggestion =
    | {
          kind: 'member';
          id: number;
          name: string;
          headline: string;
          avatar: string | null;
      }
    | { kind: 'tag'; tag: string; posts: number };

const field = ref<HTMLInputElement | HTMLTextAreaElement | null>(null);
const known = ref<Mention[]>([...(props.initialMentions ?? [])]);
const suggestions = ref<Suggestion[]>([]);
const active = ref(0);
// Where the "@…" or "#…" being typed starts in the text.
const tokenStart = ref(0);
let request = 0;
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    text,
    (value) => {
        const ids = known.value
            .filter((mention) => value.includes(`@${mention.name}`))
            .map((mention) => mention.id);

        if (ids.join() !== mentions.value.join()) {
            mentions.value = ids;
        }
    },
    { immediate: true },
);

const close = () => {
    request++;
    clearTimeout(timer);
    suggestions.value = [];
};

const load = (kind: 'member' | 'tag', query: string) => {
    const current = ++request;
    const route = kind === 'member' ? suggestMembers : suggestTags;

    clearTimeout(timer);
    timer = setTimeout(async () => {
        try {
            const response = await fetch(route({ query: { q: query } }).url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const rows = response.ok ? await response.json() : [];

            if (current === request) {
                suggestions.value = rows.map((row: object) => ({
                    kind,
                    ...row,
                }));
                active.value = 0;
            }
        } catch {
            // Offline: typing goes on without suggestions.
        }
    }, 150);
};

const detect = () => {
    const element = field.value;

    if (!element) {
        return;
    }

    const before = element.value.slice(0, element.selectionStart ?? 0);
    const tag = before.match(/(?:^|[^\p{L}\p{N}_])#([\p{L}\p{N}_]{1,50})$/u);

    if (tag) {
        tokenStart.value = before.length - tag[1].length - 1;
        load('tag', tag[1]);

        return;
    }

    const member = before.match(/(?:^|\s)@([^\n@]{0,30})$/u);
    const query = member?.[1] ?? '';

    // Stop once a name is complete or the text clearly moved on.
    if (
        !member ||
        query.split(' ').length > 3 ||
        known.value.some((mention) => query.startsWith(mention.name))
    ) {
        close();

        return;
    }

    tokenStart.value = before.length - query.length - 1;
    load('member', query);
};

const onInput = (event: Event) => {
    text.value = (event.target as HTMLInputElement).value;
    detect();
};

const pick = async (suggestion: Suggestion) => {
    const element = field.value;

    if (!element) {
        return;
    }

    const caret = element.selectionStart ?? element.value.length;
    const inserted =
        suggestion.kind === 'member'
            ? `@${suggestion.name} `
            : `#${suggestion.tag} `;

    if (
        suggestion.kind === 'member' &&
        !known.value.some((mention) => mention.id === suggestion.id)
    ) {
        known.value.push({ id: suggestion.id, name: suggestion.name });
    }

    text.value =
        element.value.slice(0, tokenStart.value) +
        inserted +
        element.value.slice(caret);
    close();

    await nextTick();
    const position = tokenStart.value + inserted.length;
    element.focus();
    element.setSelectionRange(position, position);
};

const onKeydown = (event: KeyboardEvent) => {
    if (!suggestions.value.length) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const step = event.key === 'ArrowDown' ? 1 : -1;
        active.value =
            (active.value + step + suggestions.value.length) %
            suggestions.value.length;
    } else if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();
        pick(suggestions.value[active.value]);
    } else if (event.key === 'Escape') {
        event.stopPropagation();
        close();
    }
};

defineExpose({ focus: () => field.value?.focus() });
</script>

<template>
    <div class="relative min-w-0 flex-1">
        <component
            :is="pill ? 'input' : 'textarea'"
            ref="field"
            v-bind="$attrs"
            :value="text"
            :type="pill ? 'text' : undefined"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="suggestions.length > 0"
            autocomplete="off"
            class="w-full border border-input bg-transparent text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
            :class="
                pill
                    ? 'h-9 rounded-full px-4'
                    : 'flex min-h-20 rounded-md px-3 py-2 shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50'
            "
            @input="onInput"
            @keydown="onKeydown"
            @click="detect"
            @blur="close"
        />
        <ul
            v-if="suggestions.length"
            role="listbox"
            data-test="suggestions"
            class="absolute top-full left-0 z-30 mt-1 w-72 max-w-full overflow-hidden rounded-lg border bg-popover py-1 text-popover-foreground shadow-lg"
        >
            <li
                v-for="(suggestion, index) in suggestions"
                :key="
                    suggestion.kind === 'member'
                        ? suggestion.id
                        : suggestion.tag
                "
                role="option"
                :aria-selected="index === active"
                class="flex cursor-pointer items-center gap-2 px-3 py-1.5 text-sm"
                :class="index === active ? 'bg-muted' : ''"
                @mousedown.prevent="pick(suggestion)"
                @mouseenter="active = index"
            >
                <template v-if="suggestion.kind === 'member'">
                    <MemberAvatar
                        :name="suggestion.name"
                        :src="suggestion.avatar"
                        size="xs"
                    />
                    <span class="min-w-0">
                        <span class="block truncate font-medium">
                            {{ suggestion.name }}
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ suggestion.headline }}
                        </span>
                    </span>
                </template>
                <template v-else>
                    <span class="font-medium">#{{ suggestion.tag }}</span>
                    <span class="ml-auto text-xs text-muted-foreground">
                        {{ suggestion.posts }} publication{{
                            suggestion.posts > 1 ? 's' : ''
                        }}
                    </span>
                </template>
            </li>
        </ul>
    </div>
</template>
