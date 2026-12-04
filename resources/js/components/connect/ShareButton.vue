<script setup lang="ts">
import { Copy, Mail, MessageCircle, Send, Share2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/**
 * "Partager" menu: WhatsApp, e-mail, SMS, Telegram, copy the link, and the
 * share sheet of the phone when there is one.
 */
const props = withDefaults(
    defineProps<{
        /** Path or full address of what is shared. */
        url: string;
        /** Sentence sent along with the link. */
        text: string;
        label?: string;
        variant?: 'default' | 'outline' | 'ghost';
    }>(),
    { label: 'Partager', variant: 'outline' },
);

const link = computed(() =>
    props.url.startsWith('http')
        ? props.url
        : window.location.origin + props.url,
);
const message = computed(() => `${props.text} ${link.value}`);
const hasSheet = ref(typeof navigator !== 'undefined' && 'share' in navigator);

const targets = computed(() => [
    {
        name: 'WhatsApp',
        icon: MessageCircle,
        href: `https://wa.me/?text=${encodeURIComponent(message.value)}`,
    },
    {
        name: 'E-mail',
        icon: Mail,
        href: `mailto:?subject=${encodeURIComponent(props.text)}&body=${encodeURIComponent(message.value)}`,
    },
    {
        name: 'Telegram',
        icon: Send,
        href: `https://t.me/share/url?url=${encodeURIComponent(link.value)}&text=${encodeURIComponent(props.text)}`,
    },
]);

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(link.value);
    } catch {
        // Older browsers and pages served without HTTPS.
        const field = document.createElement('textarea');
        field.value = link.value;
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        document.execCommand('copy');
        field.remove();
    }

    toast.success('Lien copié.');
}

async function sheet(): Promise<void> {
    try {
        await navigator.share({
            title: props.text,
            text: props.text,
            url: link.value,
        });
    } catch {
        // Sheet dismissed.
    }
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button :variant="variant" data-test="share-button">
                <Share2 class="size-4" /> {{ label }}
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-56" data-test="share-menu">
            <DropdownMenuLabel>Partager via</DropdownMenuLabel>
            <DropdownMenuItem
                v-for="target in targets"
                :key="target.name"
                as-child
            >
                <a
                    :href="target.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    :data-test="`share-${target.name.toLowerCase()}`"
                >
                    <component :is="target.icon" class="size-4" />
                    {{ target.name }}
                </a>
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem data-test="share-copy" @select="copy">
                <Copy class="size-4" /> Copier le lien
            </DropdownMenuItem>
            <DropdownMenuItem v-if="hasSheet" @select="sheet">
                <Share2 class="size-4" /> Autres applications…
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
