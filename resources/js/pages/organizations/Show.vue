<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Globe, MapPin, Pencil, Phone, Plus } from '@lucide/vue';
import JobRow from '@/components/connect/JobRow.vue';
import MemberAvatar from '@/components/connect/MemberAvatar.vue';
import Panel from '@/components/connect/Panel.vue';
import PostCard from '@/components/connect/PostCard.vue';
import PostComposer from '@/components/connect/PostComposer.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import jobRoutes from '@/routes/jobs';
import routes from '@/routes/organizations';
import type { Job, Organization, Post } from '@/types';

const props = defineProps<{
    organization: Organization & {
        address: string | null;
        website: string | null;
        phone: string | null;
        description: string | null;
    };
    isAdmin: boolean;
    isFollowing: boolean;
    posts: Post[];
    jobs: Job[];
}>();

const follow = () =>
    router.post(
        routes.follow(props.organization.slug).url,
        {},
        { preserveScroll: true },
    );
</script>

<template>
    <Head :title="organization.name" />

    <div class="mx-auto max-w-3xl space-y-4">
        <section class="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div class="h-20 bg-brand sm:h-28" />
            <div class="px-4 pb-5 sm:px-6">
                <MemberAvatar
                    :name="organization.name"
                    :src="organization.logo"
                    size="xl"
                    square
                    class="-mt-12 ring-4 ring-card"
                />
                <div
                    class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold">
                            {{ organization.name }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ organization.type }} ·
                            {{ organization.followers_count ?? 0 }} abonné{{
                                (organization.followers_count ?? 0) > 1
                                    ? 's'
                                    : ''
                            }}
                        </p>
                        <Badge
                            v-if="organization.status !== 'approved'"
                            variant="secondary"
                            class="mt-2"
                        >
                            {{
                                organization.status === 'pending'
                                    ? 'En attente de validation — visible de vous seul'
                                    : 'Page refusée'
                            }}
                        </Badge>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <Button
                            v-if="organization.status === 'approved'"
                            :variant="isFollowing ? 'outline' : 'default'"
                            @click="follow"
                        >
                            {{ isFollowing ? 'Abonné' : 'Suivre' }}
                        </Button>
                        <Button v-if="isAdmin" variant="outline" as-child>
                            <Link :href="routes.edit(organization.slug)">
                                <Pencil class="size-4" /> Modifier
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <Panel title="À propos">
            <p
                v-if="organization.description"
                class="text-[15px] leading-relaxed whitespace-pre-line"
            >
                {{ organization.description }}
            </p>
            <ul class="mt-3 space-y-1.5 text-sm text-muted-foreground">
                <li
                    v-if="organization.address || organization.city"
                    class="flex items-center gap-2"
                >
                    <MapPin class="size-4 shrink-0" />
                    {{
                        [organization.address, organization.city]
                            .filter(Boolean)
                            .join(', ')
                    }}
                </li>
                <li v-if="organization.phone" class="flex items-center gap-2">
                    <Phone class="size-4 shrink-0" />
                    <a :href="`tel:${organization.phone}`">
                        {{ organization.phone }}
                    </a>
                </li>
                <li v-if="organization.website" class="flex items-center gap-2">
                    <Globe class="size-4 shrink-0" />
                    <a
                        :href="organization.website"
                        target="_blank"
                        rel="noopener noreferrer nofollow"
                        class="truncate text-brand-ink hover:underline"
                    >
                        {{ organization.website }}
                    </a>
                </li>
            </ul>
        </Panel>

        <Panel v-if="jobs.length || isAdmin" title="Offres en cours">
            <template #actions>
                <Button
                    v-if="isAdmin && organization.status === 'approved'"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="jobRoutes.create()">
                        <Plus class="size-4" /> Publier une offre
                    </Link>
                </Button>
            </template>
            <ul v-if="jobs.length" class="divide-y">
                <li v-for="job in jobs" :key="job.id" class="py-3 first:pt-0">
                    <JobRow :job="job" :show-organization="false" />
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Aucune offre ouverte.
            </p>
        </Panel>

        <PostComposer
            v-if="isAdmin && organization.status === 'approved'"
            :organization-id="organization.id"
        />

        <h2 v-if="posts.length" class="px-1 pt-2 text-base font-semibold">
            Publications
        </h2>
        <PostCard v-for="post in posts" :key="post.id" :post="post" />
    </div>
</template>
