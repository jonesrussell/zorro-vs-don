<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import BuilderCanvasAsset from '@/components/builder/BuilderCanvasAsset.vue';
import type { BuilderLayer, BuilderPanel } from '@/composables/useBuilderState';

const STAGE_WIDTH = 1200;
const STAGE_HEIGHT = 400;
const PANEL_WIDTH = 400;
const PANEL_HEIGHT = 400;

const props = defineProps<{
    projectData: { panels: BuilderPanel[] };
    assets: Array<{ id: number; name: string; file_path: string }>;
    selectedLayer: { panelIndex: number; layerId: string } | null;
    onAddLayer: (
        panelIndex: number,
        assetId: number,
        x: number,
        y: number,
    ) => void;
    onUpdateLayer: (
        panelIndex: number,
        layerId: string,
        updates: Partial<Pick<BuilderLayer, 'x' | 'y' | 'scale' | 'rotation'>>,
    ) => void;
    onRemoveLayer: (panelIndex: number, layerId: string) => void;
}>();

const emit = defineEmits<{
    'update:selectedLayer': [
        value: { panelIndex: number; layerId: string } | null,
    ];
}>();

const containerRef = ref<HTMLElement | null>(null);
const stageRef = ref<InstanceType<any> | null>(null);
const stageSize = ref({ width: STAGE_WIDTH, height: STAGE_HEIGHT });
const stageScale = ref(1);
const transformerRef = ref<InstanceType<any> | null>(null);
const assetRefsMap = ref<
    Record<string, InstanceType<typeof BuilderCanvasAsset> | null>
>({});

function setAssetRef(panelIndex: number, layerId: string, el: any) {
    const key = `${panelIndex}-${layerId}`;
    if (el) {
        assetRefsMap.value[key] = el as InstanceType<typeof BuilderCanvasAsset>;
    } else {
        delete assetRefsMap.value[key];
    }
}

function fitStage() {
    if (!containerRef.value) return;
    const w = containerRef.value.clientWidth;
    const h = containerRef.value.clientHeight;
    const scale = Math.min(w / STAGE_WIDTH, h / STAGE_HEIGHT, 1);
    stageSize.value = { width: w, height: h };
    stageScale.value = scale;
}

onMounted(() => {
    fitStage();
    window.addEventListener('resize', fitStage);
});
onUnmounted(() => {
    window.removeEventListener('resize', fitStage);
});

watch(
    () => props.selectedLayer,
    async (selected) => {
        await nextTick();
        const tr = transformerRef.value?.getNode?.();
        if (!tr) return;
        if (!selected) {
            tr.nodes([]);
            tr.getLayer()?.batchDraw();
            return;
        }
        const key = `${selected.panelIndex}-${selected.layerId}`;
        const comp = assetRefsMap.value[key];
        const node = comp?.getNode?.();
        if (node) {
            tr.nodes([node]);
            tr.getLayer()?.batchDraw();
        } else {
            tr.nodes([]);
        }
    },
    { immediate: true },
);

const stageConfig = computed(() => ({
    width: stageSize.value.width,
    height: stageSize.value.height,
}));

const layerConfig = computed(() => ({
    scaleX: stageScale.value,
    scaleY: stageScale.value,
}));

const panelConfigs = [
    { id: 'panel-1' as const, x: 0, y: 0 },
    { id: 'panel-2' as const, x: PANEL_WIDTH, y: 0 },
    { id: 'panel-3' as const, x: PANEL_WIDTH * 2, y: 0 },
];

function getAssetById(assetId: number) {
    return props.assets.find((a) => a.id === assetId);
}

function handleDrop(e: DragEvent) {
    e.preventDefault();
    const payload = e.dataTransfer?.getData('application/json');
    if (!payload) return;
    let data: { assetId: number };
    try {
        data = JSON.parse(payload);
    } catch {
        return;
    }
    if (typeof data.assetId !== 'number') return;

    const container = e.currentTarget as HTMLElement;
    const rect = container.getBoundingClientRect();
    const scale = stageScale.value;
    const x = (e.clientX - rect.left) / scale;
    const y = (e.clientY - rect.top) / scale;

    const panelIndex = Math.floor(x / PANEL_WIDTH);
    if (panelIndex < 0 || panelIndex > 2) return;
    const panelX = x - panelIndex * PANEL_WIDTH;
    const panelY = y;
    if (
        panelX < 0 ||
        panelX > PANEL_WIDTH ||
        panelY < 0 ||
        panelY > PANEL_HEIGHT
    )
        return;

    props.onAddLayer(panelIndex, data.assetId, panelX, panelY);
}

function handleDragOver(e: DragEvent) {
    e.preventDefault();
    e.dataTransfer!.dropEffect = 'copy';
}

function selectLayer(panelIndex: number, layerId: string) {
    emit('update:selectedLayer', { panelIndex, layerId });
}

function handleStageClick() {
    emit('update:selectedLayer', null);
}

function handleDragEnd(
    panelIndex: number,
    layerId: string,
    node: { x: () => number; y: () => number },
) {
    props.onUpdateLayer(panelIndex, layerId, { x: node.x(), y: node.y() });
}

function handleTransformEnd(
    panelIndex: number,
    layerId: string,
    node: {
        x: () => number;
        y: () => number;
        scaleX: () => number;
        scaleY: () => number;
        rotation: () => number;
    },
) {
    props.onUpdateLayer(panelIndex, layerId, {
        x: node.x(),
        y: node.y(),
        scale: (node.scaleX() + node.scaleY()) / 2,
        rotation: node.rotation(),
    });
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key !== 'Delete' && e.key !== 'Backspace') return;
    if (!props.selectedLayer) return;
    e.preventDefault();
    props.onRemoveLayer(
        props.selectedLayer.panelIndex,
        props.selectedLayer.layerId,
    );
    emit('update:selectedLayer', null);
}

const selectedNodeId = computed(() =>
    props.selectedLayer
        ? `${props.selectedLayer.panelIndex}-${props.selectedLayer.layerId}`
        : null,
);

/**
 * Export the canvas at 1200x400 as a PNG data URL (for saving rendered image).
 */
async function captureAsDataURL(): Promise<string | null> {
    const stage = stageRef.value?.getStage?.() ?? stageRef.value?.getNode?.();
    if (!stage) return null;
    const layers = stage.getLayers?.() ?? [];
    const layer = layers[0] ?? null;
    const prevWidth = stage.width?.() ?? stage.getAttr?.('width');
    const prevHeight = stage.height?.() ?? stage.getAttr?.('height');
    const prevScaleX = layer?.scaleX?.() ?? 1;
    const prevScaleY = layer?.scaleY?.() ?? 1;
    stage.setAttrs?.({ width: STAGE_WIDTH, height: STAGE_HEIGHT });
    if (layer) {
        layer.scaleX(1);
        layer.scaleY(1);
    }
    stage.batchDraw();
    const data = stage.toDataURL({ pixelRatio: 1 });
    stage.setAttrs?.({ width: prevWidth, height: prevHeight });
    if (layer) {
        layer.scaleX(prevScaleX);
        layer.scaleY(prevScaleY);
    }
    stage.batchDraw();
    return data;
}

defineExpose({ captureAsDataURL });
</script>

<template>
    <div
        ref="containerRef"
        class="flex h-full w-full items-center justify-center overflow-hidden bg-muted/30"
        @drop="handleDrop"
        @dragover="handleDragOver"
        @keydown="handleKeydown"
        tabindex="0"
    >
        <v-stage ref="stageRef" :config="stageConfig" @click="handleStageClick">
            <v-layer :config="layerConfig">
                <v-group
                    v-for="(panelConfig, panelIndex) in panelConfigs"
                    :key="panelConfig.id"
                    :config="{
                        x: panelConfig.x,
                        y: panelConfig.y,
                        clip: {
                            x: 0,
                            y: 0,
                            width: PANEL_WIDTH,
                            height: PANEL_HEIGHT,
                        },
                    }"
                >
                    <v-rect
                        :config="{
                            x: 0,
                            y: 0,
                            width: PANEL_WIDTH,
                            height: PANEL_HEIGHT,
                            fill: 'white',
                            stroke: '#e5e7eb',
                            strokeWidth: 1,
                            listening: false,
                        }"
                    />
                    <template
                        v-for="layer in projectData.panels[panelIndex]
                            ?.layers ?? []"
                        :key="layer.layerId"
                    >
                        <BuilderCanvasAsset
                            v-if="layer.visible && getAssetById(layer.assetId)"
                            :ref="
                                (el: any) =>
                                    setAssetRef(panelIndex, layer.layerId, el)
                            "
                            :layer="layer"
                            :asset="getAssetById(layer.assetId)!"
                            :is-selected="
                                selectedNodeId ===
                                `${panelIndex}-${layer.layerId}`
                            "
                            @click="selectLayer(panelIndex, layer.layerId)"
                            @dragend="
                                (node: any) =>
                                    handleDragEnd(
                                        panelIndex,
                                        layer.layerId,
                                        node,
                                    )
                            "
                            @transformend="
                                (node: any) =>
                                    handleTransformEnd(
                                        panelIndex,
                                        layer.layerId,
                                        node,
                                    )
                            "
                        />
                    </template>
                </v-group>
                <v-transformer
                    ref="transformerRef"
                    :config="{
                        rotateEnabled: true,
                        enabledAnchors: [
                            'top-left',
                            'top-right',
                            'bottom-left',
                            'bottom-right',
                        ],
                    }"
                />
            </v-layer>
        </v-stage>
    </div>
</template>
