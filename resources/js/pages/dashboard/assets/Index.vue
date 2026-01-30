<script setup lang="ts">
defineProps<{
    assets: {
        data: Array<{
            id: number
            name: string
            file_path: string
            category: string
        }>
        links: Array<{ url: string | null; label: string; active: boolean }>
    }
    characters: Array<object>
}>()
</script>

<template>
    <div>
        <h1>Assets</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
