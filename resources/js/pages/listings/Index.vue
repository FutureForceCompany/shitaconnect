<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Store } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/connect/EmptyState.vue';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import Pager from '@/components/connect/Pager.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { price } from '@/lib/format';
import routes from '@/routes/listings';
import type { ListingItem, Option } from '@/types';

const props = defineProps<{
    scope: 'all' | 'mine';
    listings: ListingItem[];
    nextPageUrl: string | null;
    previousPageUrl: string | null;
    filters: { category: string | null; region: string; q: string };
    categories: Option[];
    regions: Option[];
}>();

const filters = reactive({
    q: props.filters.q,
    category: props.filters.category ?? '',
    region: props.filters.region,
});

const apply = () => router.get(routes.index().url, filters);
</script>

<template>
    <Head title="Annonces" />

    <div class="mx-auto max-w-4xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">Annonces professionnelles</h1>
                <p class="text-sm text-muted-foreground">
                    Cessions, matériel, locaux : entre professionnels vérifiés.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                <Button variant="outline" as-child>
                    <Link
                        :href="
                            routes.index({
                                query:
                                    scope === 'mine' ? {} : { scope: 'mine' },
                            })
                        "
                    >
                        {{
                            scope === 'mine'
                                ? 'Toutes les annonces'
                                : 'Mes annonces'
                        }}
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="routes.create()">
                        <Plus class="size-4" /> Déposer une annonce
                    </Link>
                </Button>
            </div>
        </div>

        <form
            v-if="scope === 'all'"
            class="grid gap-2 rounded-xl border bg-card p-3 shadow-xs sm:grid-cols-[1fr_1fr_1fr_auto]"
            @submit.prevent="apply"
        >
            <Input
                v-model="filters.q"
                type="search"
                placeholder="Mot-clé"
                aria-label="Mot-clé"
            />
            <NativeSelect
                v-model="filters.category"
                :options="categories"
                placeholder="Toutes les catégories"
                aria-label="Catégorie"
                @change="apply"
            />
            <NativeSelect
                v-model="filters.region"
                :options="regions"
                placeholder="Toutes les régions"
                aria-label="Région"
                @change="apply"
            />
            <Button type="submit" variant="outline">Filtrer</Button>
        </form>

        <ul
            v-if="listings.length"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <li v-for="item in listings" :key="item.id">
                <Link
                    :href="routes.show(item.id)"
                    class="group flex h-full flex-col overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    <img
                        v-if="item.image"
                        :src="item.image"
                        alt=""
                        loading="lazy"
                        class="aspect-[4/3] w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex aspect-[4/3] items-center justify-center bg-brand-soft"
                    >
                        <Store class="size-10 text-brand-ink/60" />
                    </div>
                    <div class="flex flex-1 flex-col p-3">
                        <p class="text-xs text-muted-foreground">
                            {{ item.category }} · {{ item.city }}
                        </p>
                        <p
                            class="line-clamp-2 font-semibold group-hover:underline"
                        >
                            {{ item.title }}
                        </p>
                        <p
                            class="mt-auto pt-2 text-sm font-semibold text-brand-ink"
                        >
                            {{
                                item.price !== null
                                    ? price(item.price)
                                    : 'Prix à discuter'
                            }}
                            <Badge
                                v-if="item.closed"
                                variant="secondary"
                                class="ml-1"
                            >
                                Retirée
                            </Badge>
                        </p>
                    </div>
                </Link>
            </li>
        </ul>
        <div v-else class="rounded-xl border bg-card">
            <EmptyState
                :icon="Store"
                title="Aucune annonce"
                description="Cédez un cabinet, vendez du matériel ou proposez un local à partager."
            />
        </div>

        <Pager :previous="previousPageUrl" :next="nextPageUrl" />
    </div>
</template>
