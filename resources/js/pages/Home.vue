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

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

function formatShortDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <Head title="ZORRO VS. DON — A Daily Comic Strip" />

    <div class="min-h-screen bg-[#FFFBF5]">
        <!-- Masthead -->
        <header class="relative overflow-hidden bg-[#111]">
            <!-- Subtle diagonal hatch pattern -->
            <div
                class="absolute inset-0 opacity-[0.03]"
                style="
                    background-image: repeating-linear-gradient(
                        45deg,
                        #fff 0,
                        #fff 1px,
                        transparent 0,
                        transparent 50%
                    );
                    background-size: 10px 10px;
                "
            ></div>

            <div class="relative py-14 text-center md:py-20">
                <h1
                    class="font-display text-5xl tracking-wide text-[#FFFBF5] md:text-7xl lg:text-8xl"
                >
                    ZORRO <span class="text-[#E53E3E]">VS.</span> DON
                </h1>
                <p
                    class="mt-4 text-[0.65rem] tracking-[0.35em] text-[#FFFBF5]/40 uppercase md:text-xs"
                >
                    A daily comic strip
                </p>
            </div>

            <!-- Nav bar -->
            <nav class="relative border-t border-[#FFFBF5]/10 py-3 text-center">
                <Link
                    href="/archive"
                    class="text-[0.6rem] tracking-[0.25em] text-[#FFFBF5]/50 uppercase transition-colors hover:text-[#FFFBF5]"
                >
                    Archive
                </Link>
            </nav>

            <!-- Bottom accent stripe -->
            <div class="h-[3px] bg-[#E53E3E]"></div>
        </header>

        <main class="mx-auto max-w-4xl px-5 py-10 md:py-14">
            <!-- Latest Comic -->
            <article v-if="latestComic" class="comic-entrance">
                <!-- Dateline -->
                <p
                    class="mb-5 text-center text-[0.65rem] tracking-[0.3em] text-[#8B8580] uppercase md:text-xs"
                >
                    {{ formatDate(latestComic.published_at) }}
                </p>

                <!-- Comic Frame -->
                <Link :href="`/comic/${latestComic.slug}`" class="block">
                    <div
                        class="border-[3px] border-[#111] bg-white shadow-[6px_6px_0px_#111] transition-shadow duration-200 hover:shadow-[8px_8px_0px_#E53E3E]"
                    >
                        <img
                            v-if="latestComic.rendered_path"
                            :src="`/storage/${latestComic.rendered_path}`"
                            :alt="latestComic.title"
                            class="block w-full"
                        />
                        <div
                            v-else
                            class="flex aspect-[3/1] items-center justify-center bg-[#F8F5F0]"
                        >
                            <span class="font-display text-2xl text-[#D8D3CA]"
                                >?</span
                            >
                        </div>
                    </div>
                </Link>

                <!-- Comic info & nav -->
                <div class="mt-6 flex items-start justify-between gap-4">
                    <h2 class="text-xl font-semibold text-[#111] md:text-2xl">
                        {{ latestComic.title }}
                    </h2>

                    <Link
                        v-if="archive.data.length"
                        :href="`/comic/${archive.data[0]?.slug}`"
                        class="group flex shrink-0 items-center gap-1.5 text-sm font-medium text-[#111] transition-colors hover:text-[#E53E3E]"
                    >
                        <span
                            class="inline-block transition-transform group-hover:-translate-x-0.5"
                            >&larr;</span
                        >
                        Previous
                    </Link>
                </div>
            </article>

            <!-- Empty State -->
            <section v-else class="py-24 text-center">
                <div class="mx-auto mb-8 h-px w-16 bg-[#DDD8D0]"></div>
                <p class="font-display text-3xl text-[#111]">
                    The story hasn't begun yet.
                </p>
                <p class="mt-3 text-sm text-[#8B8580]">
                    Check back soon for the first strip.
                </p>
                <div class="mx-auto mt-8 h-px w-16 bg-[#DDD8D0]"></div>
            </section>

            <!-- Archive -->
            <section v-if="archive.data.length" class="mt-16">
                <!-- Section divider -->
                <div class="flex items-center gap-4">
                    <div class="h-[2px] flex-1 bg-[#111]"></div>
                    <h2
                        class="shrink-0 text-[0.65rem] tracking-[0.4em] text-[#8B8580] uppercase md:text-xs"
                    >
                        From the Archive
                    </h2>
                    <div class="h-[2px] flex-1 bg-[#111]"></div>
                </div>

                <div
                    class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3"
                >
                    <Link
                        v-for="(comic, index) in archive.data"
                        :key="comic.id"
                        :href="`/comic/${comic.slug}`"
                        class="archive-card group"
                        :style="{ animationDelay: `${index * 60 + 200}ms` }"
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
                            {{ formatShortDate(comic.published_at) }}
                        </p>
                    </Link>
                </div>

                <!-- View All CTA -->
                <div class="mt-12 text-center">
                    <Link
                        href="/archive"
                        class="inline-block border-2 border-[#111] px-7 py-2.5 text-[0.65rem] font-semibold tracking-[0.25em] text-[#111] uppercase transition-all duration-200 hover:bg-[#111] hover:text-[#FFFBF5] hover:shadow-[4px_4px_0px_#E53E3E]"
                    >
                        View All Comics
                    </Link>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer
            class="mt-auto border-t-2 border-[#111] bg-[#111] py-8 text-center"
        >
            <p class="font-display text-sm tracking-wide text-[#FFFBF5]/30">
                ZORRO <span class="text-[#E53E3E]/40">VS.</span> DON
            </p>
            <p
                class="mt-1.5 text-[0.6rem] tracking-[0.2em] text-[#FFFBF5]/15 uppercase"
            >
                &copy; {{ new Date().getFullYear() }}
            </p>
        </footer>
    </div>
</template>

<style scoped>
@keyframes comic-entrance {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.comic-entrance {
    animation: comic-entrance 0.5s ease-out both;
}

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
