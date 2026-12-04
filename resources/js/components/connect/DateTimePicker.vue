<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { computed } from 'vue';
import DatePicker from '@/components/connect/DatePicker.vue';
import { Input } from '@/components/ui/input';

/**
 * Day and time bound to "YYYY-MM-DDTHH:mm" (or an empty value): a date field
 * with its calendar, and the phone's own time picker beside it.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        /** YYYY-MM-DD */
        min?: string;
        invalid?: boolean;
        /** Time given to a day picked before any time was typed. */
        defaultTime?: string;
    }>(),
    { defaultTime: '09:00' },
);

// Empty is '' so the field binds to plain string form values.
const model = defineModel<string | null | undefined>({ default: '' });

const date = computed({
    get: () => (model.value ? model.value.slice(0, 10) : null),
    set: (value: string | null) => {
        model.value = value
            ? `${value}T${time.value || props.defaultTime}`
            : '';
    },
});

const time = computed({
    get: () => (model.value ? model.value.slice(11, 16) : ''),
    set: (value: string | number) => {
        const text = String(value).slice(0, 5);

        if (date.value && text) {
            model.value = `${date.value}T${text}`;
        }
    },
});
</script>

<template>
    <div class="grid grid-cols-[minmax(0,1fr)_7.5rem] gap-2">
        <DatePicker :id="id" v-model="date" :min="min" :invalid="invalid" />
        <div class="relative">
            <Clock
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="time"
                type="time"
                step="300"
                class="pl-9 tabular-nums"
                :disabled="!date"
                aria-label="Heure"
            />
        </div>
    </div>
</template>
