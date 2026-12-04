<script setup lang="ts">
import { parseDate, today } from '@internationalized/date';
import { CalendarIcon, X } from '@lucide/vue';
import type { DateValue } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

/**
 * Date field bound to "YYYY-MM-DD" (or an empty value). The date can be typed
 * (31/12/2026, 31/12/26, 2026-12-31) or picked in the calendar, which has
 * month and year lists for dates far away.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        /** YYYY-MM-DD */
        min?: string;
        /** YYYY-MM-DD */
        max?: string;
        disabled?: boolean;
        invalid?: boolean;
        placeholder?: string;
        clearable?: boolean;
        class?: string;
    }>(),
    { clearable: true },
);

// Empty is '' so the field binds to plain string form values.
const model = defineModel<string | null | undefined>({ default: '' });

const TIME_ZONE = 'Africa/Casablanca';
const open = ref(false);
const text = ref('');
const typedInvalid = ref(false);

const pad = (value: number) => String(value).padStart(2, '0');

function toDisplay(value: string | null | undefined): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match ? `${match[3]}/${match[2]}/${match[1]}` : '';
}

/** "31/12/2026", "31/12/26", "31-12-2026", "2026-12-31" → "2026-12-31". */
function parseTyped(raw: string): string | null {
    let year: number;
    let month: number;
    let day: number;
    let match = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(raw);

    if (match) {
        [year, month, day] = [+match[1], +match[2], +match[3]];
    } else {
        match = /^(\d{1,2})[/.\- ](\d{1,2})[/.\- ](\d{2}|\d{4})$/.exec(raw);

        if (!match) {
            return null;
        }

        [day, month, year] = [+match[1], +match[2], +match[3]];

        if (year < 100) {
            year += 2000;
        }
    }

    const date = new Date(Date.UTC(year, month - 1, day));

    return date.getUTCFullYear() === year &&
        date.getUTCMonth() === month - 1 &&
        date.getUTCDate() === day
        ? `${year}-${pad(month)}-${pad(day)}`
        : null;
}

watch(
    model,
    (value) => {
        text.value = toDisplay(value);
        typedInvalid.value = false;
    },
    { immediate: true },
);

function toCalendar(value: string | null | undefined): DateValue | undefined {
    try {
        return value ? parseDate(value.slice(0, 10)) : undefined;
    } catch {
        return undefined;
    }
}

const calendarValue = computed(() => toCalendar(model.value));
const minValue = computed(() => toCalendar(props.min));
const maxValue = computed(() => toCalendar(props.max));

const within = (value: string) =>
    (!props.min || value >= props.min) && (!props.max || value <= props.max);

function commitText() {
    const raw = text.value.trim();

    if (raw === '') {
        model.value = '';
        typedInvalid.value = false;

        return;
    }

    const value = parseTyped(raw);

    if (value === null || !within(value)) {
        typedInvalid.value = true;

        return;
    }

    typedInvalid.value = false;
    model.value = value;
    text.value = toDisplay(value);
}

function pick(value: DateValue | DateValue[] | null | undefined) {
    const date = Array.isArray(value) ? value[0] : value;
    model.value = date ? date.toString() : '';
    open.value = false;
}

const placeholderDate = computed<DateValue>(
    () => calendarValue.value ?? minValue.value ?? today(TIME_ZONE),
);
</script>

<template>
    <div :class="cn('relative', props.class)">
        <Input
            :id="id"
            v-model="text"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            class="pr-16 tabular-nums"
            :placeholder="placeholder ?? 'jj/mm/aaaa'"
            :disabled="disabled"
            :aria-invalid="invalid || typedInvalid || undefined"
            @blur="commitText"
            @keydown.enter.prevent="commitText"
        />
        <div
            class="absolute top-1/2 right-1 flex -translate-y-1/2 items-center"
        >
            <button
                v-if="clearable && model && !disabled"
                type="button"
                class="rounded p-1 text-muted-foreground hover:text-foreground"
                aria-label="Effacer la date"
                @click="model = ''"
            >
                <X class="size-4" />
            </button>
            <Popover v-model:open="open">
                <PopoverTrigger as-child>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        class="text-muted-foreground hover:text-foreground"
                        :disabled="disabled"
                        aria-label="Ouvrir le calendrier"
                    >
                        <CalendarIcon class="size-4" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent class="w-auto p-0" align="end">
                    <Calendar
                        :model-value="calendarValue"
                        :default-placeholder="placeholderDate"
                        locale="fr-FR"
                        :week-starts-on="1"
                        :min-value="minValue"
                        :max-value="maxValue"
                        layout="month-and-year"
                        initial-focus
                        @update:model-value="pick"
                    />
                </PopoverContent>
            </Popover>
        </div>
        <p v-if="typedInvalid" class="mt-1 text-xs text-destructive">
            Date non reconnue. Exemple : 31/12/2026.
        </p>
    </div>
</template>
