<script setup lang="ts">
import { FileText } from '@lucide/vue';
import { ref } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PostDocument } from '@/types';

defineProps<{ images: string[]; document: PostDocument | null }>();

// Image shown full size; null when the viewer is closed.
const zoomed = ref<string | null>(null);

const fileSize = (bytes: number) =>
    bytes >= 1048576
        ? `${(bytes / 1048576).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} Mo`
        : `${Math.max(1, Math.round(bytes / 1024))} Ko`;
</script>

<template>
    <div v-if="images.length || document">
        <div
            v-if="images.length"
            class="grid gap-0.5 overflow-hidden border-y bg-border"
            :class="images.length > 1 ? 'grid-cols-2' : 'grid-cols-1'"
            data-test="post-images"
        >
            <button
                v-for="(image, index) in images"
                :key="image"
                type="button"
                class="block bg-muted"
                :class="images.length === 3 && index === 0 ? 'col-span-2' : ''"
                :aria-label="`Agrandir l’image ${index + 1} sur ${images.length}`"
                @click="zoomed = image"
            >
                <img
                    :src="image"
                    alt=""
                    loading="lazy"
                    class="w-full object-cover"
                    :class="
                        images.length === 1
                            ? 'max-h-[32rem]'
                            : images.length === 3 && index === 0
                              ? 'aspect-[2/1]'
                              : 'aspect-[4/3]'
                    "
                />
            </button>
        </div>

        <a
            v-if="document"
            :href="document.url"
            target="_blank"
            rel="noopener"
            class="mx-4 mb-3 flex items-center gap-3 rounded-lg border p-3 hover:bg-muted"
            data-test="post-document"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-soft"
            >
                <FileText class="size-5 text-brand-ink" />
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium">
                    {{ document.name }}
                </span>
                <span class="block text-xs text-muted-foreground">
                    PDF · {{ fileSize(document.size) }}
                </span>
            </span>
        </a>

        <Dialog
            :open="zoomed !== null"
            @update:open="(open) => !open && (zoomed = null)"
        >
            <DialogContent class="max-w-4xl p-2 sm:max-w-4xl">
                <DialogTitle class="sr-only"
                    >Image de la publication</DialogTitle
                >
                <DialogDescription class="sr-only">
                    Image affichée en grand
                </DialogDescription>
                <img
                    v-if="zoomed"
                    :src="zoomed"
                    alt=""
                    class="max-h-[80vh] w-full rounded object-contain"
                />
            </DialogContent>
        </Dialog>
    </div>
</template>
