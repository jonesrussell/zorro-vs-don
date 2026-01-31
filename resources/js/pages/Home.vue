<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    rendered_path: string | null;
    thumbnail_path: string | null;
    published_at: string;
}

interface Props {
    latestComic: Comic | null;
    archive: {
        data: Comic[];
        links: unknown[];
        next_page_url: string | null;
    };
}

defineProps<Props>();
</script>

<template>
    <Head title="ZORRO VS. DON" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-8 text-center">
            <h1 class="text-4xl font-bold">ZORRO VS. DON</h1>
            <p class="mt-2 text-gray-600">A daily comic strip</p>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <!-- Latest Comic -->
            <section v-if="latestComic" class="mb-12">
                <div class="aspect-[3/1] bg-gray-100">
                    <img
                        v-if="latestComic.rendered_path"
                        :src="`/storage/${latestComic.rendered_path}`"
                        :alt="latestComic.title"
                        class="h-full w-full object-contain"
                    />
                    <div v-else class="flex h-full items-center justify-center">
                        <p class="text-gray-400">No image yet</p>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold">
                            {{ latestComic.title }}
                        </h2>
                        <p class="text-sm text-gray-500">
                            {{ latestComic.published_at }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            v-if="archive.data.length"
                            :href="`/comic/${archive.data[0]?.slug}`"
                            class="text-blue-500"
                        >
                            &larr; Previous
                        </Link>
                    </div>
                </div>
            </section>

            <section v-else class="py-12 text-center">
                <p class="text-gray-500">
                    No comics published yet. Check back soon!
                </p>
            </section>

            <!-- Archive -->
            <section v-if="archive.data.length" class="mt-12">
                <h2 class="mb-6 text-2xl font-bold">Archive</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Link
                        v-for="comic in archive.data"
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
                    </Link>
                </div>
            </section>
        </main>
    </div>
</template>
