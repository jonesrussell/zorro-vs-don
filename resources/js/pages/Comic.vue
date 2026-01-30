<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    rendered_path: string | null;
    published_at: string;
}

interface Props {
    comic: Comic;
    prevComic: Comic | null;
    nextComic: Comic | null;
}

defineProps<Props>();
</script>

<template>
    <Head :title="comic.title" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-4 text-center">
            <Link href="/" class="text-2xl font-bold">ZORRO VS. DON</Link>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <div class="aspect-[3/1] bg-gray-100">
                <img
                    v-if="comic.rendered_path"
                    :src="`/storage/${comic.rendered_path}`"
                    :alt="comic.title"
                    class="h-full w-full object-contain"
                />
            </div>

            <div class="mt-4">
                <h1 class="text-2xl font-semibold">{{ comic.title }}</h1>
                <p class="text-sm text-gray-500">{{ comic.published_at }}</p>
            </div>

            <nav class="mt-6 flex justify-between">
                <Link
                    v-if="prevComic"
                    :href="`/comic/${prevComic.slug}`"
                    class="text-blue-500"
                >
                    &larr; {{ prevComic.title }}
                </Link>
                <span v-else></span>

                <Link
                    v-if="nextComic"
                    :href="`/comic/${nextComic.slug}`"
                    class="text-blue-500"
                >
                    {{ nextComic.title }} &rarr;
                </Link>
                <span v-else></span>
            </nav>
        </main>
    </div>
</template>
