<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    thumbnail_path: string | null;
    published_at: string;
}

interface Props {
    comics: {
        data: Comic[];
        links: unknown[];
        next_page_url: string | null;
        current_page: number;
    };
}

defineProps<Props>();
</script>

<template>
    <Head title="Archive - ZORRO VS. DON" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-4 text-center">
            <Link href="/" class="text-2xl font-bold">ZORRO VS. DON</Link>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <h1 class="mb-6 text-3xl font-bold">Archive</h1>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                <Link
                    v-for="comic in comics.data"
                    :key="comic.id"
                    :href="`/comic/${comic.slug}`"
                    class="group"
                >
                    <div class="aspect-[3/1] bg-gray-100">
                        <img
                            v-if="comic.thumbnail_path"
                            :src="`/storage/${comic.thumbnail_path}`"
                            :alt="comic.title"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <p class="mt-1 text-sm group-hover:text-blue-500">
                        {{ comic.title }}
                    </p>
                    <p class="text-xs text-gray-400">
                        {{ comic.published_at }}
                    </p>
                </Link>
            </div>
        </main>
    </div>
</template>
