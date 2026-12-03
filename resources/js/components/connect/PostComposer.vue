<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import TextArea from '@/components/connect/TextArea.vue';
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

const user = computed(() => usePage().props.auth.user);
const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm<{
    body: string;
    image: File | null;
    organization_id: number | string;
    group_id: number | string;
}>({
    body: '',
    image: null,
    organization_id: props.organizationId ?? '',
    group_id: props.groupId ?? '',
});

const pickImage = (event: Event) => {
    form.image = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const clearImage = () => {
    form.image = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const submit = () =>
    form.post(posts.store().url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset('body', 'image');
            clearImage();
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
                <TextArea
                    v-model="form.body"
                    required
                    maxlength="5000"
                    rows="3"
                    :placeholder="
                        placeholder ??
                        'Partagez une actualité, un cas, une question avec vos confrères…'
                    "
                    aria-label="Nouvelle publication"
                />
                <InputError :message="form.errors.body" />
                <InputError :message="form.errors.image" />

                <p
                    v-if="form.image"
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <span class="truncate">{{ form.image.name }}</span>
                    <button
                        type="button"
                        aria-label="Retirer l’image"
                        @click="clearImage"
                    >
                        <X class="size-4" />
                    </button>
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="pickImage"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground"
                        @click="fileInput?.click()"
                    >
                        <ImagePlus class="size-4" /> Image
                    </Button>

                    <select
                        v-if="!organizationId && !groupId && postAs?.length"
                        v-model="form.organization_id"
                        aria-label="Publier en tant que"
                        class="h-8 max-w-52 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-card"
                    >
                        <option value="">En mon nom</option>
                        <option
                            v-for="organization in postAs"
                            :key="organization.id"
                            :value="organization.id"
                        >
                            {{ organization.name }}
                        </option>
                    </select>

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
