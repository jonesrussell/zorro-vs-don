<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import BuilderAssetsPanel from '@/components/builder/BuilderAssetsPanel.vue';
import BuilderCanvas from '@/components/builder/BuilderCanvas.vue';
import BuilderLayersPanel from '@/components/builder/BuilderLayersPanel.vue';
import BuilderPropertiesPanel from '@/components/builder/BuilderPropertiesPanel.vue';
import BuilderToolbar from '@/components/builder/BuilderToolbar.vue';
import PublishModal from '@/components/builder/PublishModal.vue';
import { Button } from '@/components/ui/button';
import { useBuilderClipboard } from '@/composables/useBuilderClipboard';
import { useBuilderHistory } from '@/composables/useBuilderHistory';
import {
    useBuilderKeyboard,
    type BuilderTool,
} from '@/composables/useBuilderKeyboard';
import { useBuilderState } from '@/composables/useBuilderState';
import type { BuilderLayer, LayerUpdates } from '@/composables/useBuilderState';
import { useBuilderViewport } from '@/composables/useBuilderViewport';
import {
    save as saveRoute,
    publish as publishRoute,
} from '@/routes/dashboard/builder';

// Canvas dimensions matching BuilderCanvas constants
const CANVAS_WIDTH = 6 * 2 + 400 * 3 + 8 * 2; // 1228
const CANVAS_HEIGHT = 6 * 2 + 400; // 412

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
    category?: string;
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
    addTextLayer,
    addBackgroundLayer,
    updateLayerById,
    removeLayer,
    duplicateLayer,
    getLayerById,
    reorderLayer,
    setLayerVisibility,
} = useBuilderState(props.comic.project_data);

const { canUndo, canRedo, snapshot, undo, redo } =
    useBuilderHistory(projectData);

const {
    containerRef,
    stageConfig,
    zoomPercent,
    fitToView,
    zoomIn,
    zoomOut,
    handleWheel,
    startPan,
    movePan,
    endPan,
    screenToCanvas,
    isPanning,
} = useBuilderViewport(CANVAS_WIDTH, CANVAS_HEIGHT);

const selectedLayer = ref<{ panelIndex: number; layerId: string } | null>(null);
const activeTool = ref<BuilderTool>('select');
const saveMessage = ref('');
const saveError = ref('');
const publishModalOpen = ref(false);
const saving = ref(false);
const publishing = ref(false);
const rendering = ref(false);
const canvasRef = ref<InstanceType<typeof BuilderCanvas> | null>(null);

// Selected layer object for properties panel
const selectedLayerObj = computed<BuilderLayer | null>(() => {
    if (!selectedLayer.value) return null;
    return (
        getLayerById(
            selectedLayer.value.panelIndex,
            selectedLayer.value.layerId,
        ) ?? null
    );
});

// Clipboard
function addLayerFromClipboard(panelIndex: number, layer: BuilderLayer): void {
    snapshot();
    const panel = projectData.value.panels[panelIndex];
    if (!panel) return;
    const maxZ = panel.layers.length
        ? Math.max(...panel.layers.map((l) => l.zIndex)) + 1
        : 0;
    const newLayer = {
        ...layer,
        layerId: crypto.randomUUID?.() ?? `layer-${Date.now()}`,
        zIndex: maxZ,
    };
    panel.layers.push(newLayer);
    selectedLayer.value = { panelIndex, layerId: newLayer.layerId };
}

const { copy, paste } = useBuilderClipboard(projectData, addLayerFromClipboard);

// Wrapped mutations that snapshot before changes
function wrappedAddLayer(
    panelIndex: number,
    assetId: number,
    x: number,
    y: number,
) {
    snapshot();
    const layer = addLayer(panelIndex, assetId, x, y);
    selectedLayer.value = { panelIndex, layerId: layer.layerId };
}

function wrappedAddTextLayer(panelIndex: number, x: number, y: number) {
    snapshot();
    const layer = addTextLayer(panelIndex, x, y);
    selectedLayer.value = { panelIndex, layerId: layer.layerId };
    activeTool.value = 'select';
}

function wrappedAddBackgroundLayer(panelIndex: number, assetId: number) {
    snapshot();
    addBackgroundLayer(panelIndex, assetId);
}

function wrappedUpdateLayer(
    panelIndex: number,
    layerId: string,
    updates: LayerUpdates,
) {
    snapshot();
    updateLayerById(panelIndex, layerId, updates);
}

function wrappedRemoveLayer(panelIndex: number, layerId: string) {
    snapshot();
    removeLayer(panelIndex, layerId);
    if (
        selectedLayer.value?.panelIndex === panelIndex &&
        selectedLayer.value?.layerId === layerId
    ) {
        selectedLayer.value = null;
    }
}

function wrappedReorderLayer(
    panelIndex: number,
    layerId: string,
    direction: 'up' | 'down',
) {
    snapshot();
    reorderLayer(panelIndex, layerId, direction);
}

function wrappedSetLayerVisibility(
    panelIndex: number,
    layerId: string,
    visible: boolean,
) {
    snapshot();
    setLayerVisibility(panelIndex, layerId, visible);
}

// Properties panel handler
function handlePropertyUpdate(updates: LayerUpdates) {
    if (!selectedLayer.value) return;
    wrappedUpdateLayer(
        selectedLayer.value.panelIndex,
        selectedLayer.value.layerId,
        updates,
    );
}

// Keyboard actions
const { spaceHeld } = useBuilderKeyboard(
    {
        undo,
        redo,
        deleteSelected: () => {
            if (!selectedLayer.value) return;
            wrappedRemoveLayer(
                selectedLayer.value.panelIndex,
                selectedLayer.value.layerId,
            );
        },
        duplicateSelected: () => {
            if (!selectedLayer.value) return;
            snapshot();
            const newLayer = duplicateLayer(
                selectedLayer.value.panelIndex,
                selectedLayer.value.layerId,
            );
            if (newLayer) {
                selectedLayer.value = {
                    panelIndex: selectedLayer.value.panelIndex,
                    layerId: newLayer.layerId,
                };
            }
        },
        copySelected: () => {
            if (!selectedLayer.value) return;
            copy(selectedLayer.value.panelIndex, selectedLayer.value.layerId);
        },
        pasteToPanel: () => {
            const panelIndex = selectedLayer.value?.panelIndex ?? 0;
            paste(panelIndex);
        },
        nudge: (dx: number, dy: number) => {
            if (!selectedLayer.value) return;
            const layer = getLayerById(
                selectedLayer.value.panelIndex,
                selectedLayer.value.layerId,
            );
            if (!layer) return;
            wrappedUpdateLayer(
                selectedLayer.value.panelIndex,
                selectedLayer.value.layerId,
                { x: layer.x + dx, y: layer.y + dy },
            );
        },
    },
    activeTool,
);

// Pan/zoom event handlers for the canvas container
function handleCanvasWheel(e: WheelEvent) {
    handleWheel(e);
}

function handleCanvasMouseDown(e: MouseEvent) {
    if (spaceHeld.value || e.button === 1) {
        e.preventDefault();
        startPan(e);
    }
}

function handleCanvasMouseMove(e: MouseEvent) {
    if (isPanning.value) {
        movePan(e);
    }
}

function handleCanvasMouseUp() {
    endPan();
}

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
        category: a.category,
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

            <main class="flex min-w-0 flex-1 flex-col">
                <BuilderToolbar
                    :active-tool="activeTool"
                    :zoom-percent="zoomPercent"
                    :can-undo="canUndo"
                    :can-redo="canRedo"
                    @update:active-tool="activeTool = $event"
                    @zoom-in="zoomIn"
                    @zoom-out="zoomOut"
                    @fit-to-view="fitToView"
                    @undo="undo"
                    @redo="redo"
                />

                <div
                    ref="containerRef"
                    class="flex-1 overflow-hidden bg-muted/30"
                    @wheel="handleCanvasWheel"
                    @mousedown="handleCanvasMouseDown"
                    @mousemove="handleCanvasMouseMove"
                    @mouseup="handleCanvasMouseUp"
                    @mouseleave="handleCanvasMouseUp"
                >
                    <BuilderCanvas
                        ref="canvasRef"
                        :project-data="projectData"
                        :assets="assetsForCanvas"
                        :selected-layer="selectedLayer"
                        :active-tool="activeTool"
                        :stage-config="stageConfig"
                        :space-held="spaceHeld"
                        :is-panning="isPanning"
                        :on-add-layer="wrappedAddLayer"
                        :on-add-background-layer="wrappedAddBackgroundLayer"
                        :on-add-text-layer="wrappedAddTextLayer"
                        :on-update-layer="wrappedUpdateLayer"
                        :on-remove-layer="wrappedRemoveLayer"
                        :screen-to-canvas="screenToCanvas"
                        @update:selected-layer="selectedLayer = $event"
                        @stage-background-pointerdown="
                            (e: MouseEvent) => {
                                if (e.button === 0) startPan(e);
                            }
                        "
                    />
                </div>
            </main>

            <aside class="flex w-72 flex-col border-l bg-background">
                <BuilderPropertiesPanel
                    :layer="selectedLayerObj"
                    @update-property="handlePropertyUpdate"
                />

                <BuilderLayersPanel
                    :project-data="projectData"
                    :assets="assetsForCanvas"
                    :selected-layer="selectedLayer"
                    :on-reorder="wrappedReorderLayer"
                    :on-toggle-visibility="wrappedSetLayerVisibility"
                    :on-delete="wrappedRemoveLayer"
                    @update:selected-layer="selectedLayer = $event"
                />
            </aside>
        </div>
    </div>

    <PublishModal
        :open="publishModalOpen"
        :comic-title="comic.title"
        @close="publishModalOpen = false"
        @publish="handlePublish"
    />
</template>
