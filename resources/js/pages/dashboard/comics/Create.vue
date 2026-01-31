<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Comics', href: '/dashboard/comics' },
    { title: 'New Comic', href: '/dashboard/comics/create' },
];

const form = useForm({
    title: '',
});

function submit() {
    form.post('/dashboard/comics');
}
</script>

<template>
    <Head title="New Comic" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-2xl p-6">
            <h1 class="mb-6 text-2xl font-bold">Create New Comic</h1>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <Label for="title">Title</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        placeholder="Episode 1: The Beginning"
                    />
                    <p
                        v-if="form.errors.title"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.title }}
                    </p>
                </div>

                <Button type="submit" :disabled="form.processing">
                    Create & Open Builder
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
