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

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <Head title="Archive — ZORRO VS. DON" />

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
                <span
                    class="text-[0.6rem] tracking-[0.25em] text-[#FFFBF5]/50 uppercase"
                >
                    Archive
                </span>
            </div>
            <div class="h-[3px] bg-[#E53E3E]"></div>
        </header>

        <main class="mx-auto max-w-4xl px-5 py-10 md:py-14">
            <h1
                class="text-center text-[0.7rem] tracking-[0.4em] text-[#8B8580] uppercase md:text-xs"
            >
                All Comics
            </h1>

            <div
                class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3"
            >
                <Link
                    v-for="(comic, index) in comics.data"
                    :key="comic.id"
                    :href="`/comic/${comic.slug}`"
                    class="archive-card group"
                    :style="{ animationDelay: `${index * 50 + 100}ms` }"
                >
                    <div
                        class="overflow-hidden border-2 border-[#111] bg-white transition-all duration-200 group-hover:-translate-y-1 group-hover:shadow-[4px_4px_0px_#111]"
                    >
                        <div class="aspect-[3/1]">
                            <img
                                v-if="comic.thumbnail_path"
                                :src="`/storage/${comic.thumbnail_path}`"
                                :alt="comic.title"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="h-full bg-[#F8F5F0]"></div>
                        </div>
                    </div>
                    <p
                        class="mt-2.5 text-sm font-medium text-[#111] transition-colors group-hover:text-[#E53E3E]"
                    >
                        {{ comic.title }}
                    </p>
                    <p class="mt-0.5 text-[0.65rem] text-[#8B8580]">
                        {{ formatDate(comic.published_at) }}
                    </p>
                </Link>
            </div>

            <!-- Empty State -->
            <div v-if="!comics.data.length" class="py-24 text-center">
                <div class="mx-auto mb-8 h-px w-16 bg-[#DDD8D0]"></div>
                <p class="font-display text-2xl text-[#111]">No comics yet.</p>
                <p class="mt-3 text-sm text-[#8B8580]">
                    The archive is empty. Check back soon.
                </p>
                <div class="mx-auto mt-8 h-px w-16 bg-[#DDD8D0]"></div>
            </div>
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

<style scoped>
@keyframes archive-card-in {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.archive-card {
    opacity: 0;
    animation: archive-card-in 0.4s ease-out forwards;
}
</style>
