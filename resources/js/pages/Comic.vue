<script setup lang="ts">
defineProps<{
    comic: {
        id: number
        title: string
        slug: string
        rendered_path: string | null
    }
    prevComic: {
        id: number
        title: string
        slug: string
    } | null
    nextComic: {
        id: number
        title: string
        slug: string
    } | null
}>()
</script>

<template>
    <div>
        <h1>{{ comic.title }}</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
