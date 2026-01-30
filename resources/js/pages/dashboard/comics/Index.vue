<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

interface Comic {
    id: number;
    title: string;
    slug: string;
    status: string;
    published_at: string | null;
}

interface Props {
    comics: {
        data: Comic[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Comics', href: '/dashboard/comics' },
];
</script>

<template>
    <Head title="Comics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-2xl font-bold">Comics</h1>
                <Link href="/dashboard/comics/create">
                    <Button>New Comic</Button>
                </Link>
            </div>

            <div class="grid gap-4">
                <Link
                    v-for="comic in comics.data"
                    :key="comic.id"
                    :href="`/dashboard/builder/${comic.id}`"
                    class="block rounded-lg border p-4 hover:bg-gray-50"
                >
                    <h2 class="font-semibold">{{ comic.title }}</h2>
                    <p class="text-sm text-muted-foreground">
                        Status: {{ comic.status }}
                    </p>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
