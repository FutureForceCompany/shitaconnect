<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { ref } from 'vue';
import MentionInput from '@/components/connect/MentionInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import posts from '@/routes/posts';

const props = defineProps<{
    postId: number;
    /** Top-level comment being answered. */
    parentId?: number;
    placeholder: string;
    label: string;
}>();

const emit = defineEmits<{ sent: [] }>();

const input = ref<InstanceType<typeof MentionInput> | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm<{
    body: string;
    image: File | null;
    mentions: number[];
    parent_id: number | null;
}>({ body: '', image: null, mentions: [], parent_id: props.parentId ?? null });

const clearImage = () => {
    form.image = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const submit = () =>
    form.post(posts.comment(props.postId).url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset('body', 'image', 'mentions');
            clearImage();
            emit('sent');
        },
    });

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <form class="space-y-1" @submit.prevent="submit">
        <div class="flex items-center gap-1.5">
            <MentionInput
                ref="input"
                v-model="form.body"
                v-model:mentions="form.mentions"
                pill
                required
                maxlength="2000"
                :placeholder="placeholder"
                :aria-label="label"
            />
            <input
                ref="fileInput"
                type="file"
                accept="image/*"
                class="hidden"
                @change="
                    form.image =
                        ($event.target as HTMLInputElement).files?.[0] ?? null
                "
            />
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="size-8 shrink-0 text-muted-foreground"
                aria-label="Joindre une image"
                @click="fileInput?.click()"
            >
                <ImagePlus class="size-4" />
            </Button>
            <Button
                type="submit"
                size="sm"
                :variant="parentId ? 'outline' : 'default'"
                :disabled="form.processing"
            >
                {{ parentId ? 'Répondre' : 'Envoyer' }}
            </Button>
        </div>
        <p
            v-if="form.image"
            class="flex items-center gap-2 px-3 text-xs text-muted-foreground"
        >
            <span class="truncate">{{ form.image.name }}</span>
            <button
                type="button"
                aria-label="Retirer l’image"
                @click="clearImage"
            >
                <X class="size-3.5" />
            </button>
        </p>
        <InputError :message="form.errors.body || form.errors.image" />
    </form>
</template>
