<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import BuilderAssetsPanel from '@/components/builder/BuilderAssetsPanel.vue';
import BuilderCanvas from '@/components/builder/BuilderCanvas.vue';
import BuilderLayersPanel from '@/components/builder/BuilderLayersPanel.vue';
import PublishModal from '@/components/builder/PublishModal.vue';
import { Button } from '@/components/ui/button';
import { useBuilderState } from '@/composables/useBuilderState';
import {
    save as saveRoute,
    publish as publishRoute,
} from '@/routes/dashboard/builder';

interface Comic {
    id: number;
    title: string;
    slug: string;
    project_data: {
        panels: Array<{ id: string; layers: unknown[] }>;
    };
}

interface Asset {
    id: number;
    name: string;
    file_path: string;
    character_id?: number | null;
    character?: { id: number; name: string; color: string } | null;
}

interface Character {
    id: number;
    name: string;
    color: string;
}

const props = defineProps<{
    comic: Comic;
    assets: Asset[];
    characters: Character[];
}>();

const {
    projectData,
    addLayer,
    updateLayerById,
    removeLayer,
    reorderLayer,
    setLayerVisibility,
} = useBuilderState(props.comic.project_data);

const selectedLayer = ref<{ panelIndex: number; layerId: string } | null>(null);
const saveMessage = ref('');
const saveError = ref('');
const publishModalOpen = ref(false);
const saving = ref(false);
const publishing = ref(false);
const rendering = ref(false);
const canvasRef = ref<InstanceType<typeof BuilderCanvas> | null>(null);

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function handleSave() {
    saveError.value = '';
    saving.value = true;
    try {
        const url = saveRoute.url({ comic: props.comic.id });
        const res = await fetch(url, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ project_data: projectData.value }),
            credentials: 'same-origin',
        });
        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            throw new Error(data.message || `Save failed: ${res.status}`);
        }
        saveMessage.value = 'Saved!';
        setTimeout(() => (saveMessage.value = ''), 2000);
    } catch (e) {
        saveError.value = e instanceof Error ? e.message : 'Save failed';
    } finally {
        saving.value = false;
    }
}

async function renderImage(): Promise<boolean> {
    const dataUrl = await canvasRef.value?.captureAsDataURL?.();
    if (!dataUrl) return false;
    const url = `/dashboard/builder/${props.comic.id}/render`;
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ image: dataUrl }),
        credentials: 'same-origin',
    });
    if (!res.ok) {
        const data = await res.json().catch(() => ({}));
        throw new Error(data.message || `Render failed: ${res.status}`);
    }
    return true;
}

async function handlePublish(payload: {
    publishNow: boolean;
    scheduledAt?: string;
}) {
    publishModalOpen.value = false;
    publishing.value = true;
    saveError.value = '';
    try {
        const url = publishRoute.url({ comic: props.comic.id });
        const body: Record<string, unknown> = {
            publish_now: payload.publishNow,
        };
        if (!payload.publishNow && payload.scheduledAt)
            body.scheduled_at = payload.scheduledAt;
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify(body),
            credentials: 'same-origin',
        });
        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            throw new Error(data.message || `Publish failed: ${res.status}`);
        }
        saveMessage.value = payload.publishNow ? 'Published!' : 'Scheduled!';
        if (payload.publishNow) {
            rendering.value = true;
            try {
                const ok = await renderImage();
                if (ok) saveMessage.value = 'Published! Image saved.';
            } catch {
                saveMessage.value =
                    'Published! Render image failed — use "Render image" to retry.';
            } finally {
                rendering.value = false;
            }
        }
        setTimeout(() => (saveMessage.value = ''), 2000);
    } catch (e) {
        saveError.value = e instanceof Error ? e.message : 'Publish failed';
    } finally {
        publishing.value = false;
    }
}

async function handleRenderImage() {
    saveError.value = '';
    rendering.value = true;
    try {
        await renderImage();
        saveMessage.value = 'Image saved!';
        setTimeout(() => (saveMessage.value = ''), 2000);
    } catch (e) {
        saveError.value = e instanceof Error ? e.message : 'Render failed';
    } finally {
        rendering.value = false;
    }
}

const assetsForCanvas = computed(() =>
    props.assets.map((a) => ({
        id: a.id,
        name: a.name,
        file_path: a.file_path,
    })),
);
</script>

<template>
    <Head :title="`Builder - ${comic.title}`" />

    <div class="flex h-screen flex-col">
        <header class="flex items-center justify-between border-b px-4 py-2">
            <div class="flex items-center gap-4">
                <Link
                    :href="'/dashboard/comics'"
                    class="text-sm text-muted-foreground hover:text-foreground"
                >
                    ← Back
                </Link>
                <h1 class="font-semibold">{{ comic.title }}</h1>
                <span
                    v-if="saveMessage"
                    class="text-sm text-green-600 dark:text-green-400"
                >
                    {{ saveMessage }}
                </span>
                <span v-if="saveError" class="text-sm text-destructive">{{
                    saveError
                }}</span>
            </div>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="saving"
                    @click="handleSave"
                >
                    {{ saving ? 'Saving…' : 'Save' }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="rendering"
                    @click="handleRenderImage"
                >
                    {{ rendering ? 'Rendering…' : 'Render image' }}
                </Button>
                <Button
                    size="sm"
                    :disabled="publishing"
                    @click="publishModalOpen = true"
                >
                    {{ publishing ? 'Publishing…' : 'Publish' }}
                </Button>
            </div>
        </header>

        <div class="flex flex-1 overflow-hidden">
            <BuilderAssetsPanel :assets="assets" :characters="characters" />

            <main class="min-w-0 flex-1">
                <BuilderCanvas
                    ref="canvasRef"
                    :project-data="projectData"
                    :assets="assetsForCanvas"
                    :selected-layer="selectedLayer"
                    :on-add-layer="addLayer"
                    :on-update-layer="updateLayerById"
                    :on-remove-layer="removeLayer"
                    @update:selected-layer="selectedLayer = $event"
                />
            </main>

            <BuilderLayersPanel
                :project-data="projectData"
                :assets="assetsForCanvas"
                :selected-layer="selectedLayer"
                :on-reorder="reorderLayer"
                :on-toggle-visibility="setLayerVisibility"
                :on-delete="removeLayer"
                @update:selected-layer="selectedLayer = $event"
            />
        </div>
    </div>

    <PublishModal
        :open="publishModalOpen"
        :comic-title="comic.title"
        @close="publishModalOpen = false"
        @publish="handlePublish"
    />
</template>
