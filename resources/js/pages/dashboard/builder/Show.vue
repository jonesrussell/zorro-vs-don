<script setup lang="ts">
defineProps<{
    comic: {
        id: number
        title: string
        slug: string
        project_data: object
        status: string
    }
    assets: Array<object>
    characters: Array<object>
}>()
</script>

<template>
    <div>
        <h1>Comic Builder</h1>
        <!-- Stub: Implementation pending -->
    </div>
</template>
