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

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}
</script>

<template>
    <Head :title="`${comic.title} — ZORRO VS. DON`" />

    <div class="min-h-screen bg-[#FFFBF5]">
        <!-- Compact Header -->
        <header class="bg-[#111]">
            <div
                class="mx-auto flex max-w-4xl items-center justify-between px-5 py-4"
            >
                <Link
                    href="/"
                    class="font-display text-lg tracking-wide text-[#FFFBF5] transition-opacity hover:opacity-80 md:text-xl"
                >
                    ZORRO <span class="text-[#E53E3E]">VS.</span> DON
                </Link>
                <Link
                    href="/archive"
                    class="text-[0.6rem] tracking-[0.25em] text-[#FFFBF5]/50 uppercase transition-colors hover:text-[#FFFBF5]"
                >
                    Archive
                </Link>
            </div>
            <div class="h-[3px] bg-[#E53E3E]"></div>
        </header>

        <main class="mx-auto max-w-4xl px-5 py-10 md:py-14">
            <!-- Dateline -->
            <p
                class="mb-5 text-center text-[0.65rem] tracking-[0.3em] text-[#8B8580] uppercase md:text-xs"
            >
                {{ formatDate(comic.published_at) }}
            </p>

            <!-- Comic Frame -->
            <div
                class="border-[3px] border-[#111] bg-white shadow-[6px_6px_0px_#111]"
            >
                <img
                    v-if="comic.rendered_path"
                    :src="`/storage/${comic.rendered_path}`"
                    :alt="comic.title"
                    class="block w-full"
                />
                <div
                    v-else
                    class="flex aspect-[3/1] items-center justify-center bg-[#F8F5F0]"
                >
                    <span class="font-display text-2xl text-[#D8D3CA]">?</span>
                </div>
            </div>

            <!-- Title -->
            <h1
                class="mt-6 text-center text-xl font-semibold text-[#111] md:text-2xl"
            >
                {{ comic.title }}
            </h1>

            <!-- Navigation -->
            <nav
                class="mt-8 flex items-center justify-between border-t-2 border-[#111] pt-6"
            >
                <Link
                    v-if="prevComic"
                    :href="`/comic/${prevComic.slug}`"
                    class="group flex items-center gap-2 text-sm font-medium text-[#111] transition-colors hover:text-[#E53E3E]"
                >
                    <span
                        class="inline-block transition-transform group-hover:-translate-x-1"
                        >&larr;</span
                    >
                    <span class="hidden sm:inline">{{ prevComic.title }}</span>
                    <span class="sm:hidden">Previous</span>
                </Link>
                <span v-else></span>

                <Link
                    href="/"
                    class="text-[0.65rem] tracking-[0.2em] text-[#8B8580] uppercase transition-colors hover:text-[#111]"
                >
                    Latest
                </Link>

                <Link
                    v-if="nextComic"
                    :href="`/comic/${nextComic.slug}`"
                    class="group flex items-center gap-2 text-sm font-medium text-[#111] transition-colors hover:text-[#E53E3E]"
                >
                    <span class="hidden sm:inline">{{ nextComic.title }}</span>
                    <span class="sm:hidden">Next</span>
                    <span
                        class="inline-block transition-transform group-hover:translate-x-1"
                        >&rarr;</span
                    >
                </Link>
                <span v-else></span>
            </nav>
        </main>

        <!-- Footer -->
        <footer
            class="mt-auto border-t-2 border-[#111] bg-[#111] py-6 text-center"
        >
            <Link
                href="/"
                class="font-display text-xs tracking-wide text-[#FFFBF5]/30 transition-opacity hover:text-[#FFFBF5]/60"
            >
                ZORRO <span class="text-[#E53E3E]/30">VS.</span> DON
            </Link>
        </footer>
    </div>
</template>
