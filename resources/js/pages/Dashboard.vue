<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

interface Comic {
    id: number;
    title: string;
    slug: string;
    status: string;
    published_at: string | null;
}

interface Props {
    recentComics: Comic[];
    stats: {
        drafts: number;
        published: number;
        total: number;
    };
    flash?: {
        error?: string;
        message?: string;
    };
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <div
                v-if="flash?.error"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/30 dark:text-red-200"
            >
                {{ flash.error }}
            </div>
            <!-- Stats -->
            <div class="mb-8 grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        Total Comics
                    </h3>
                    <p class="mt-1 text-3xl font-bold">{{ stats.total }}</p>
                </div>
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        Published
                    </h3>
                    <p class="mt-1 text-3xl font-bold text-green-600">
                        {{ stats.published }}
                    </p>
                </div>
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        Drafts
                    </h3>
                    <p class="mt-1 text-3xl font-bold text-yellow-600">
                        {{ stats.drafts }}
                    </p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mb-8">
                <h2 class="mb-4 text-lg font-semibold">Quick Actions</h2>
                <div class="flex gap-4">
                    <Link href="/dashboard/comics/create">
                        <Button>New Comic</Button>
                    </Link>
                    <Link href="/dashboard/assets">
                        <Button variant="outline">Manage Assets</Button>
                    </Link>
                </div>
            </div>

            <!-- Recent Comics -->
            <div>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Recent Comics</h2>
                    <Link
                        href="/dashboard/comics"
                        class="text-sm text-blue-500"
                    >
                        View All &rarr;
                    </Link>
                </div>

                <div v-if="recentComics.length" class="grid gap-4">
                    <Link
                        v-for="comic in recentComics"
                        :key="comic.id"
                        :href="`/dashboard/builder/${comic.id}`"
                        class="flex items-center justify-between rounded-lg border p-4 hover:bg-accent"
                    >
                        <div>
                            <h3 class="font-medium">{{ comic.title }}</h3>
                            <p class="text-sm text-muted-foreground">
                                {{ comic.status }}
                            </p>
                        </div>
                        <span class="text-muted-foreground">&rarr;</span>
                    </Link>
                </div>

                <div v-else class="rounded-lg border p-8 text-center">
                    <p class="text-muted-foreground">No comics yet.</p>
                    <Link
                        href="/dashboard/comics/create"
                        class="mt-2 inline-block text-blue-500"
                    >
                        Create your first comic &rarr;
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
