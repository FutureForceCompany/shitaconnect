<script setup lang="ts">
import { Check, ChevronsUpDown, Search, X } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxGroup,
    ComboboxInput,
    ComboboxItem,
    ComboboxLabel,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, nextTick, ref, watch } from 'vue';
import { cn } from '@/lib/utils';

export type SelectOption = {
    value: string | number;
    label: string;
    description?: string;
    /** Options sharing a group are listed under that heading. */
    group?: string;
};

/**
 * The select of every form: a button that opens a list, with a search box
 * as soon as the list is long. Keyboard: type to filter, arrows to move,
 * Enter to pick, Escape to close. `name` adds a hidden input for plain forms.
 */
const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        /** Text of the button when nothing is chosen. */
        placeholder?: string;
        /** Show the cross that empties the field. */
        clearable?: boolean;
        /** Search box: by default, from 8 options. */
        searchable?: boolean;
        disabled?: boolean;
        invalid?: boolean;
        id?: string;
        name?: string;
        size?: 'default' | 'sm';
        class?: string;
    }>(),
    { clearable: false, searchable: undefined, size: 'default' },
);

const emit = defineEmits<{ change: [value: string | number | null] }>();

const model = defineModel<string | number | null>({ default: null });

const open = ref(false);
const search = ref('');
const root = ref<{ highlightFirstItem?: () => void } | null>(null);

const withSearch = computed(
    () => props.searchable ?? props.options.length >= 8,
);

// Options are matched as text: "3" and 3 are the same choice.
const selected = computed(() =>
    model.value === null || model.value === undefined || model.value === ''
        ? null
        : (props.options.find(
              (option) => String(option.value) === String(model.value),
          ) ?? null),
);

// A value saved before the list changed stays visible instead of vanishing.
const label = computed(() =>
    selected.value
        ? selected.value.label
        : model.value !== null &&
            model.value !== undefined &&
            model.value !== ''
          ? String(model.value)
          : '',
);

const fold = (text: string) =>
    text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLocaleLowerCase();

const shown = computed(() => {
    const query = fold(search.value.trim());

    return query === ''
        ? props.options
        : props.options.filter((option) =>
              fold(`${option.label} ${option.group ?? ''}`).includes(query),
          );
});

const groups = computed(() => {
    const result: { name: string | null; options: SelectOption[] }[] = [];

    for (const option of shown.value) {
        const name = option.group ?? null;
        const last = result[result.length - 1];

        if (last && last.name === name) {
            last.options.push(option);
        } else {
            result.push({ name, options: [option] });
        }
    }

    return result;
});

watch(search, () => void nextTick(() => root.value?.highlightFirstItem?.()));

watch(open, (value) => {
    if (!value) {
        search.value = '';
    }
});

function pick(raw: unknown) {
    if (typeof raw !== 'string') {
        return;
    }

    const option = props.options.find((item) => String(item.value) === raw);
    const value = option ? option.value : null;

    model.value = value;
    open.value = false;
    emit('change', value);
}

function clear() {
    model.value = typeof model.value === 'number' ? null : '';
    emit('change', null);
}
</script>

<template>
    <ComboboxRoot
        ref="root"
        v-model:open="open"
        :model-value="selected ? String(selected.value) : ''"
        :disabled="disabled"
        ignore-filter
        :class="cn('relative w-full min-w-0', props.class)"
        @update:model-value="pick"
    >
        <input v-if="name" type="hidden" :name="name" :value="model ?? ''" />
        <ComboboxAnchor as-child>
            <ComboboxTrigger as-child>
                <button
                    :id="id"
                    type="button"
                    :disabled="disabled"
                    :aria-invalid="invalid || undefined"
                    :class="
                        cn(
                            'flex w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 text-left text-base shadow-xs transition-[color,box-shadow] outline-none hover:border-ring/60 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive md:text-sm dark:bg-card',
                            size === 'sm' ? 'h-8' : 'h-9',
                            clearable && label ? 'pr-14' : 'pr-8',
                        )
                    "
                >
                    <span
                        class="truncate"
                        :class="label ? '' : 'text-muted-foreground'"
                    >
                        {{ label || placeholder || 'Choisir…' }}
                    </span>
                </button>
            </ComboboxTrigger>
        </ComboboxAnchor>
        <div
            class="pointer-events-none absolute top-1/2 right-2 flex -translate-y-1/2 items-center gap-1"
        >
            <button
                v-if="clearable && label && !disabled"
                type="button"
                class="pointer-events-auto rounded p-0.5 text-muted-foreground hover:text-foreground"
                aria-label="Effacer"
                @click.stop="clear"
            >
                <X class="size-4" />
            </button>
            <ChevronsUpDown
                class="size-4 text-muted-foreground"
                aria-hidden="true"
            />
        </div>

        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="4"
                class="z-50 w-[var(--reka-combobox-trigger-width)] min-w-52 overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0"
            >
                <div
                    v-if="withSearch"
                    class="flex items-center gap-2 border-b px-3"
                >
                    <Search
                        class="size-4 shrink-0 opacity-50"
                        aria-hidden="true"
                    />
                    <ComboboxInput
                        v-model="search"
                        auto-focus
                        class="h-9 w-full bg-transparent text-base outline-none placeholder:text-muted-foreground md:text-sm"
                        placeholder="Rechercher…"
                    />
                </div>
                <!-- Without a search box the list still needs the focus. -->
                <ComboboxInput
                    v-else
                    v-model="search"
                    auto-focus
                    class="sr-only"
                    aria-label="Filtrer"
                />
                <ComboboxViewport class="max-h-64 overflow-y-auto p-1">
                    <ComboboxEmpty
                        class="px-2 py-3 text-center text-sm text-muted-foreground"
                    >
                        Aucun résultat
                    </ComboboxEmpty>
                    <ComboboxGroup
                        v-for="(group, index) in groups"
                        :key="group.name ?? index"
                    >
                        <ComboboxLabel
                            v-if="group.name"
                            class="px-2 pt-2 pb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            {{ group.name }}
                        </ComboboxLabel>
                        <ComboboxItem
                            v-for="option in group.options"
                            :key="option.value"
                            :value="String(option.value)"
                            :text-value="option.label"
                            class="relative flex cursor-default items-start gap-2 rounded-sm px-2 py-2 text-sm outline-hidden select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground md:py-1.5"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-primary"
                                :class="
                                    selected &&
                                    String(selected.value) ===
                                        String(option.value)
                                        ? 'opacity-100'
                                        : 'opacity-0'
                                "
                                aria-hidden="true"
                            />
                            <span class="grid min-w-0">
                                <span class="truncate">{{ option.label }}</span>
                                <span
                                    v-if="option.description"
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ option.description }}
                                </span>
                            </span>
                        </ComboboxItem>
                    </ComboboxGroup>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
