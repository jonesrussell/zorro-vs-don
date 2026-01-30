<script setup lang="ts">
defineProps<{
    comics: {
        data: Array<{
            id: number
            title: string
            slug: string
            status: string
            created_at: string
        }>
        links: Array<{ url: string | null; label: string; active: boolean }>
    }
}>()
</script>

<template>
    <div>
        <h1>Comics</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
