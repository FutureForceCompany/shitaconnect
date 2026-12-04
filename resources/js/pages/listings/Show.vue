<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { MapPin, Pencil, Phone } from '@lucide/vue';
import MemberRow from '@/components/connect/MemberRow.vue';
import Panel from '@/components/connect/Panel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { price, timeAgo } from '@/lib/format';
import routes from '@/routes/listings';
import type { ListingItem } from '@/types';

const props = defineProps<{ listing: ListingItem }>();

const toggle = () =>
    router.patch(
        routes.close(props.listing.id).url,
        {},
        { preserveScroll: true },
    );

const remove = () => {
    if (confirm('Supprimer cette annonce ?')) {
        router.delete(routes.destroy(props.listing.id).url);
    }
};
</script>

<template>
    <Head :title="listing.title" />

    <div class="mx-auto max-w-3xl space-y-4">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <img
                v-if="listing.image"
                :src="listing.image"
                alt=""
                class="max-h-96 w-full object-cover"
            />
            <div class="p-4 sm:p-6">
                <p class="text-sm text-muted-foreground">
                    {{ listing.category }} · publiée
                    {{ timeAgo(listing.created_at) }}
                </p>
                <h1 class="text-2xl font-bold">{{ listing.title }}</h1>
                <p class="mt-1 text-lg font-semibold text-brand-ink">
                    {{
                        listing.price !== null
                            ? price(listing.price)
                            : 'Prix à discuter'
                    }}
                </p>
                <p
                    class="mt-1 flex items-center gap-1 text-sm text-muted-foreground"
                >
                    <MapPin class="size-4" /> {{ listing.city }}
                </p>
                <Badge v-if="listing.closed" variant="secondary" class="mt-2">
                    Annonce retirée
                </Badge>
                <p class="mt-4 text-[15px] leading-relaxed whitespace-pre-line">
                    {{ listing.description }}
                </p>
                <div
                    v-if="listing.mine || listing.can_delete"
                    class="mt-4 flex flex-wrap gap-2 border-t pt-4"
                >
                    <template v-if="listing.mine">
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="routes.edit(listing.id)">
                                <Pencil class="size-4" /> Modifier
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" @click="toggle">
                            {{
                                listing.closed
                                    ? 'Remettre en ligne'
                                    : 'Marquer comme vendu / retirer'
                            }}
                        </Button>
                    </template>
                    <Button variant="ghost" size="sm" @click="remove">
                        Supprimer
                    </Button>
                </div>
            </div>
        </section>

        <Panel v-if="!listing.mine" title="Contacter l’annonceur">
            <MemberRow :member="listing.author">
                <Button v-if="listing.contact_phone" as-child>
                    <a :href="`tel:${listing.contact_phone}`">
                        <Phone class="size-4" /> {{ listing.contact_phone }}
                    </a>
                </Button>
            </MemberRow>
            <p class="mt-3 text-xs text-muted-foreground">
                Ouvrez le profil pour vous connecter et lui écrire.
            </p>
        </Panel>
    </div>
</template>
