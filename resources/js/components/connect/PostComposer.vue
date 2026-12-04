<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { ChartBar, FileText, ImagePlus, Plus, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import MentionInput from '@/components/connect/MentionInput.vue';
import SelectBox from '@/components/connect/SelectBox.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import posts from '@/routes/posts';
import type { Organization } from '@/types';

const props = defineProps<{
    /** Pages the member administers and can publish as. */
    postAs?: Organization[];
    /** Force publishing as this page (organisation page). */
    organizationId?: number;
    /** Publish inside this group. */
    groupId?: number;
    placeholder?: string;
}>();

const MAX_IMAGES = 4;

const user = computed(() => usePage().props.auth.user);
const imageInput = ref<HTMLInputElement | null>(null);
const documentInput = ref<HTMLInputElement | null>(null);

const form = useForm<{
    body: string;
    images: File[];
    document: File | null;
    mentions: number[];
    poll_options: string[];
    poll_days: number;
    organization_id: number | string;
    group_id: number | string;
}>({
    body: '',
    images: [],
    document: null,
    mentions: [],
    poll_options: [],
    poll_days: 7,
    organization_id: props.organizationId ?? '',
    group_id: props.groupId ?? '',
});

const pollDurations = [
    { value: 1, label: '1 jour' },
    { value: 3, label: '3 jours' },
    { value: 7, label: '1 semaine' },
    { value: 14, label: '2 semaines' },
];

const authors = computed(() =>
    (props.postAs ?? []).map((organization) => ({
        value: organization.id,
        label: organization.name,
    })),
);

// A post carries images, or a document, or a poll: never two at once.
const polling = computed(() => form.poll_options.length > 0);
const previews = ref<string[]>([]);

const refreshPreviews = () => {
    previews.value.forEach((url) => URL.revokeObjectURL(url));
    previews.value = form.images.map((image) => URL.createObjectURL(image));
};

onBeforeUnmount(() =>
    previews.value.forEach((url) => URL.revokeObjectURL(url)),
);

const addImages = (event: Event) => {
    const input = event.target as HTMLInputElement;

    form.images = [...form.images, ...(input.files ?? [])].slice(0, MAX_IMAGES);
    form.document = null;
    form.poll_options = [];
    input.value = '';
    refreshPreviews();
};

const removeImage = (index: number) => {
    form.images = form.images.filter((_, position) => position !== index);
    refreshPreviews();
};

const pickDocument = (event: Event) => {
    const input = event.target as HTMLInputElement;

    form.document = input.files?.[0] ?? null;
    form.images = [];
    form.poll_options = [];
    input.value = '';
    refreshPreviews();
};

const togglePoll = () => {
    form.poll_options = polling.value ? [] : ['', ''];
    form.images = [];
    form.document = null;
    refreshPreviews();
};

const errors = computed(() =>
    Object.entries(form.errors as Record<string, string>)
        .filter(([key]) => /^(images|document|poll_)/.test(key))
        .map(([, message]) => message),
);

const submit = () =>
    form
        .transform((data) => ({
            ...data,
            poll_options: data.poll_options.map((option) => option.trim()),
            poll_days: data.poll_options.length ? data.poll_days : null,
        }))
        .post(posts.store().url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                form.reset(
                    'body',
                    'images',
                    'document',
                    'mentions',
                    'poll_options',
                    'poll_days',
                );
                refreshPreviews();
            },
        });
</script>

<template>
    <form
        class="rounded-xl border bg-card p-4 shadow-xs"
        @submit.prevent="submit"
    >
        <div class="flex gap-3">
            <MemberAvatar :name="user.name" :src="user.avatar" />
            <div class="min-w-0 flex-1 space-y-2">
                <MentionInput
                    v-model="form.body"
                    v-model:mentions="form.mentions"
                    required
                    maxlength="5000"
                    rows="3"
                    :placeholder="
                        placeholder ??
                        'Partagez une actualité, un cas, une question… @ pour mentionner, # pour un sujet'
                    "
                    aria-label="Nouvelle publication"
                />
                <InputError :message="form.errors.body" />
                <InputError
                    v-for="message in errors"
                    :key="message"
                    :message="message"
                />

                <ul
                    v-if="previews.length"
                    class="grid grid-cols-4 gap-2"
                    data-test="image-previews"
                >
                    <li
                        v-for="(preview, index) in previews"
                        :key="preview"
                        class="relative"
                    >
                        <img
                            :src="preview"
                            alt=""
                            class="aspect-square w-full rounded-md border object-cover"
                        />
                        <button
                            type="button"
                            class="absolute top-1 right-1 rounded-full bg-background/90 p-0.5 shadow"
                            :aria-label="`Retirer l’image ${index + 1}`"
                            @click="removeImage(index)"
                        >
                            <X class="size-3.5" />
                        </button>
                    </li>
                </ul>

                <p
                    v-if="form.document"
                    class="flex items-center gap-2 rounded-md border p-2 text-sm"
                >
                    <FileText class="size-4 shrink-0 text-brand-ink" />
                    <span class="truncate">{{ form.document.name }}</span>
                    <button
                        type="button"
                        class="ml-auto"
                        aria-label="Retirer le document"
                        @click="form.document = null"
                    >
                        <X class="size-4" />
                    </button>
                </p>

                <fieldset
                    v-if="polling"
                    class="space-y-2 rounded-md border p-3"
                >
                    <legend class="px-1 text-xs font-semibold">Sondage</legend>
                    <div
                        v-for="(_, index) in form.poll_options"
                        :key="index"
                        class="flex gap-2"
                    >
                        <input
                            v-model="form.poll_options[index]"
                            type="text"
                            required
                            maxlength="80"
                            :placeholder="`Option ${index + 1}`"
                            :aria-label="`Option ${index + 1}`"
                            class="h-9 min-w-0 flex-1 rounded-md border border-input bg-transparent px-3 text-base outline-none focus-visible:border-ring md:text-sm"
                        />
                        <Button
                            v-if="form.poll_options.length > 2"
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-9 text-muted-foreground"
                            :aria-label="`Retirer l’option ${index + 1}`"
                            @click="form.poll_options.splice(index, 1)"
                        >
                            <X class="size-4" />
                        </Button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-if="form.poll_options.length < 4"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="form.poll_options.push('')"
                        >
                            <Plus class="size-4" /> Ajouter une option
                        </Button>
                        <label
                            class="ml-auto flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            Durée
                            <SelectBox
                                :model-value="form.poll_days"
                                class="w-32"
                                @update:model-value="
                                    form.poll_days = Number($event) || 7
                                "
                                size="sm"
                                :options="pollDurations"
                            />
                        </label>
                    </div>
                </fieldset>

                <div class="flex flex-wrap items-center gap-1">
                    <input
                        ref="imageInput"
                        type="file"
                        accept="image/*"
                        multiple
                        class="hidden"
                        data-test="image-input"
                        @change="addImages"
                    />
                    <input
                        ref="documentInput"
                        type="file"
                        accept="application/pdf"
                        class="hidden"
                        data-test="document-input"
                        @change="pickDocument"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="px-2 text-muted-foreground"
                        :disabled="form.images.length >= MAX_IMAGES"
                        title="Jusqu’à 4 images"
                        @click="imageInput?.click()"
                    >
                        <ImagePlus class="size-4" /> Images
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="px-2 text-muted-foreground"
                        title="Joindre un PDF"
                        @click="documentInput?.click()"
                    >
                        <FileText class="size-4" /> Document
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="px-2"
                        :class="
                            polling
                                ? 'font-semibold text-brand-ink'
                                : 'text-muted-foreground'
                        "
                        :aria-pressed="polling"
                        @click="togglePoll"
                    >
                        <ChartBar class="size-4" /> Sondage
                    </Button>

                    <SelectBox
                        v-if="!organizationId && !groupId && postAs?.length"
                        :model-value="form.organization_id"
                        class="w-52"
                        size="sm"
                        placeholder="En mon nom"
                        clearable
                        aria-label="Publier en tant que"
                        :options="authors"
                        @update:model-value="
                            form.organization_id = $event ?? ''
                        "
                    />

                    <Button
                        type="submit"
                        size="sm"
                        class="ml-auto"
                        :disabled="form.processing || !form.body.trim()"
                    >
                        Publier
                    </Button>
                </div>
            </div>
        </div>
    </form>
</template>
