<script setup lang="ts">
defineProps<{
    latestComic: {
        id: number
        title: string
        slug: string
        rendered_path: string | null
    } | null
    archive: {
        data: Array<{
            id: number
            title: string
            slug: string
            thumbnail_path: string | null
        }>
        links: Array<{ url: string | null; label: string; active: boolean }>
    }
}>()
</script>

<template>
    <div>
        <h1>ZORRO VS. DON</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
