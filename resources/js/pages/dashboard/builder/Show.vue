<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    project_data: {
        panels: Array<{
            id: string;
            layers: unknown[];
        }>;
    };
}

interface Props {
    comic: Comic;
    assets: unknown[];
    characters: unknown[];
}

defineProps<Props>();
</script>

<template>
    <Head :title="`Builder - ${comic.title}`" />

    <div class="flex h-screen flex-col">
        <header class="flex items-center justify-between border-b px-4 py-2">
            <div class="flex items-center gap-4">
                <a href="/dashboard/comics" class="text-sm">&larr; Back</a>
                <h1 class="font-semibold">{{ comic.title }}</h1>
            </div>
            <div class="flex gap-2">
                <button class="rounded bg-gray-200 px-3 py-1">Save</button>
                <button class="rounded bg-blue-500 px-3 py-1 text-white">
                    Publish
                </button>
            </div>
        </header>

        <div class="flex flex-1 overflow-hidden">
            <!-- Assets Panel -->
            <aside class="w-64 overflow-y-auto border-r p-4">
                <h2 class="mb-4 font-semibold">Assets</h2>
                <p class="text-sm text-gray-500">
                    {{ assets.length }} assets available
                </p>
            </aside>

            <!-- Canvas -->
            <main class="flex-1 bg-gray-100 p-4">
                <div class="mx-auto aspect-[3/1] max-w-4xl bg-white shadow">
                    <p class="p-8 text-center text-gray-400">
                        Konva canvas will render here
                    </p>
                </div>
            </main>

            <!-- Layers Panel -->
            <aside class="w-64 overflow-y-auto border-l p-4">
                <h2 class="mb-4 font-semibold">Layers</h2>
                <div v-for="panel in comic.project_data.panels" :key="panel.id">
                    <h3 class="text-sm font-medium">{{ panel.id }}</h3>
                </div>
            </aside>
        </div>
    </div>
</template>
