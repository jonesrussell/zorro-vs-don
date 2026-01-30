<script setup lang="ts">
defineProps<{
    comics: {
        data: Array<{
            id: number
            title: string
            slug: string
            thumbnail_path: string | null
            published_at: string
        }>
        links: Array<{ url: string | null; label: string; active: boolean }>
        current_page: number
    }
}>()
</script>

<template>
    <div>
        <h1>Archive</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
