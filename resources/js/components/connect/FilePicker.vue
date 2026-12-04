<script setup lang="ts">
import { FileText, ImagePlus, Upload, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';

/**
 * File field with an immediate preview: the chosen image is shown before
 * anything is sent, a document shows its name and size. Files can be dropped
 * on it. `name` keeps it usable in a plain (non-JavaScript-bound) form.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        name?: string;
        accept?: string;
        /** Image already saved, shown until another one is chosen. */
        current?: string | null;
        /** Shape of the preview. */
        shape?: 'square' | 'round' | 'wide' | 'document';
        /** Refused above this size, before any upload. */
        maxMb?: number;
        /** Text of the button when nothing is chosen. */
        label?: string;
        hint?: string;
    }>(),
    {
        accept: 'image/*',
        shape: 'square',
        maxMb: 4,
        label: 'Choisir une image',
    },
);

const model = defineModel<File | null>({ default: null });

const input = ref<HTMLInputElement | null>(null);
const preview = ref<string | null>(null);
const tooBig = ref(false);
const dragging = ref(false);

const release = () => {
    if (preview.value) {
        URL.revokeObjectURL(preview.value);
        preview.value = null;
    }
};

watch(model, (file) => {
    release();

    if (file && file.type.startsWith('image/')) {
        preview.value = URL.createObjectURL(file);
    }

    // Emptied from outside (form reset): the native field follows.
    if (!file && input.value) {
        input.value.value = '';
    }
});

onBeforeUnmount(release);

function take(file: File | null) {
    tooBig.value = !!file && file.size > props.maxMb * 1024 * 1024;

    if (tooBig.value) {
        if (input.value) {
            input.value.value = '';
        }

        model.value = null;

        return;
    }

    model.value = file;
}

function onDrop(event: DragEvent) {
    dragging.value = false;
    const file = event.dataTransfer?.files?.[0] ?? null;

    if (!file || !input.value) {
        return;
    }

    // Put the dropped file in the native field too, so a plain form sends it.
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.value.files = transfer.files;
    take(file);
}

const shown = computed(() => preview.value ?? props.current ?? null);

const size = computed(() => {
    const bytes = model.value?.size ?? 0;

    return bytes >= 1024 * 1024
        ? `${(bytes / 1024 / 1024).toFixed(1).replace('.', ',')} Mo`
        : `${Math.max(1, Math.round(bytes / 1024))} Ko`;
});

const frame = computed(
    () =>
        ({
            square: 'size-24 rounded-lg',
            round: 'size-24 rounded-full',
            wide: 'aspect-[4/1] w-full rounded-lg',
            document: 'hidden',
        })[props.shape],
);
</script>

<template>
    <div
        class="grid gap-2 rounded-lg border border-dashed p-3 transition-colors"
        :class="dragging ? 'border-ring bg-accent/40' : 'border-input'"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop"
    >
        <div
            class="flex gap-3"
            :class="shape === 'wide' ? 'flex-col' : 'items-center'"
        >
            <div
                v-if="shape !== 'document'"
                class="grid shrink-0 place-items-center overflow-hidden border bg-muted text-muted-foreground"
                :class="frame"
            >
                <img
                    v-if="shown"
                    :src="shown"
                    alt="Aperçu"
                    class="size-full object-cover"
                    data-test="file-preview"
                />
                <ImagePlus v-else class="size-6" aria-hidden="true" />
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p
                    v-if="model"
                    class="flex min-w-0 items-center gap-2 text-sm"
                    data-test="file-name"
                >
                    <FileText class="size-4 shrink-0 text-muted-foreground" />
                    <span class="truncate font-medium">{{ model.name }}</span>
                    <span class="shrink-0 text-xs text-muted-foreground">
                        {{ size }}
                    </span>
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="input?.click()"
                    >
                        <Upload class="size-4" />
                        {{ model || current ? 'Changer' : label }}
                    </Button>
                    <Button
                        v-if="model"
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="take(null)"
                    >
                        <X class="size-4" /> Annuler ce choix
                    </Button>
                    <slot name="actions" />
                </div>
                <p v-if="model && preview" class="text-xs text-brand-ink">
                    Aperçu : l’image sera enregistrée avec le formulaire.
                </p>
                <p v-else-if="hint" class="text-xs text-muted-foreground">
                    {{ hint }}
                </p>
                <p v-if="tooBig" class="text-xs text-destructive" role="alert">
                    Fichier trop lourd : {{ maxMb }} Mo au plus.
                </p>
            </div>
        </div>
        <input
            :id="id"
            ref="input"
            type="file"
            :name="name"
            :accept="accept"
            class="sr-only"
            @change="
                take(($event.target as HTMLInputElement).files?.[0] ?? null)
            "
        />
    </div>
</template>
