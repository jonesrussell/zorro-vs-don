<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Asset {
    id: number;
    name: string;
    file_path: string;
    category: string;
    thumbnail_path: string | null;
}

interface Props {
    assets: {
        data: Asset[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    characters: { id: number; name: string; color: string }[];
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Assets', href: '/dashboard/assets' },
];
</script>

<template>
    <Head title="Assets" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <h1 class="mb-6 text-2xl font-bold">Assets</h1>

            <div class="grid grid-cols-4 gap-4 md:grid-cols-6 lg:grid-cols-8">
                <div
                    v-for="asset in assets.data"
                    :key="asset.id"
                    class="aspect-square rounded-lg border p-2"
                >
                    <img
                        v-if="asset.file_path"
                        :src="`/storage/${asset.file_path}`"
                        :alt="asset.name"
                        class="h-full w-full object-contain"
                    />
                    <div class="mt-1 truncate text-center text-xs">
                        {{ asset.name }}
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
