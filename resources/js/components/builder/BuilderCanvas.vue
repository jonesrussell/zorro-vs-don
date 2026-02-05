<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue';
import BuilderCanvasAsset from '@/components/builder/BuilderCanvasAsset.vue';
import BuilderCanvasText from '@/components/builder/BuilderCanvasText.vue';
import type { BuilderTool } from '@/composables/useBuilderKeyboard';
import type {
    BuilderLayer,
    BuilderAssetLayer,
    BuilderTextLayer,
    BuilderPanel,
    LayerUpdates,
} from '@/composables/useBuilderState';

const PANEL_WIDTH = 400;
const PANEL_HEIGHT = 400;
const GUTTER = 8;
const SNAP_THRESHOLD_PX = 8;
const OUTER_FRAME = 6;
const CANVAS_WIDTH = OUTER_FRAME * 2 + PANEL_WIDTH * 3 + GUTTER * 2;
const CANVAS_HEIGHT = OUTER_FRAME * 2 + PANEL_HEIGHT;

function snapToPanelEdges(
    x: number,
    y: number,
    width: number = 0,
    height: number = 0,
    threshold: number = SNAP_THRESHOLD_PX,
): { x: number; y: number } {
    const centerX = 200;
    const centerY = 200;

    const xTargets: number[] = [0];
    if (width > 0) {
        xTargets.push(centerX - width / 2, PANEL_WIDTH - width);
    } else {
        xTargets.push(centerX, PANEL_WIDTH);
    }
    let bestX = x;
    let bestXDist = Infinity;
    for (const t of xTargets) {
        const d = Math.abs(x - t);
        if (d <= threshold && d < bestXDist) {
            bestXDist = d;
            bestX = t;
        }
    }

    const yTargets: number[] = [0];
    if (height > 0) {
        yTargets.push(centerY - height / 2, PANEL_HEIGHT - height);
    } else {
        yTargets.push(centerY, PANEL_HEIGHT);
    }
    let bestY = y;
    let bestYDist = Infinity;
    for (const t of yTargets) {
        const d = Math.abs(y - t);
        if (d <= threshold && d < bestYDist) {
            bestYDist = d;
            bestY = t;
        }
    }

    return { x: bestX, y: bestY };
}

const props = defineProps<{
    projectData: { panels: BuilderPanel[] };
    assets: Array<{
        id: number;
        name: string;
        file_path: string;
        category?: string;
    }>;
    selectedLayer: { panelIndex: number; layerId: string } | null;
    activeTool: BuilderTool;
    stageConfig: {
        width: number;
        height: number;
        scaleX: number;
        scaleY: number;
        x: number;
        y: number;
    };
    spaceHeld: boolean;
    isPanning?: boolean;
    onAddLayer: (
        panelIndex: number,
        assetId: number,
        x: number,
        y: number,
    ) => void;
    onAddBackgroundLayer: (panelIndex: number, assetId: number) => void;
    onAddTextLayer: (panelIndex: number, x: number, y: number) => void;
    onUpdateLayer: (
        panelIndex: number,
        layerId: string,
        updates: LayerUpdates,
    ) => void;
    onRemoveLayer: (panelIndex: number, layerId: string) => void;
    screenToCanvas: (
        screenX: number,
        screenY: number,
    ) => { x: number; y: number };
}>();

const emit = defineEmits<{
    'update:selectedLayer': [
        value: { panelIndex: number; layerId: string } | null,
    ];
    'stage-background-pointerdown': [evt: MouseEvent];
}>();

const stageRef = ref<InstanceType<any> | null>(null);
const transformerRef = ref<InstanceType<any> | null>(null);
const assetRefsMap = ref<
    Record<
        string,
        InstanceType<
            typeof BuilderCanvasAsset | typeof BuilderCanvasText
        > | null
    >
>({});

// Text editing state
const editingTextLayer = ref<{ panelIndex: number; layerId: string } | null>(
    null,
);
const editTextValue = ref('');
const editTextStyle = ref<Record<string, string>>({});

function setAssetRef(panelIndex: number, layerId: string, el: any) {
    const key = `${panelIndex}-${layerId}`;
    if (el) {
        assetRefsMap.value[key] = el;
    } else {
        delete assetRefsMap.value[key];
    }
}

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
        const node = (comp as any)?.getNode?.();
        if (node) {
            tr.nodes([node]);
            tr.getLayer()?.batchDraw();
        } else {
            tr.nodes([]);
        }
    },
    { immediate: true },
);

// Panel layout positions (accounting for frame + gutter)
const panelConfigs = [
    { id: 'panel-1' as const, x: OUTER_FRAME, y: OUTER_FRAME },
    {
        id: 'panel-2' as const,
        x: OUTER_FRAME + PANEL_WIDTH + GUTTER,
        y: OUTER_FRAME,
    },
    {
        id: 'panel-3' as const,
        x: OUTER_FRAME + (PANEL_WIDTH + GUTTER) * 2,
        y: OUTER_FRAME,
    },
];

function getAssetById(assetId: number) {
    return props.assets.find((a) => a.id === assetId);
}

function isAssetLayer(layer: BuilderLayer): layer is BuilderAssetLayer {
    return layer.type === 'asset';
}

function isTextLayer(layer: BuilderLayer): layer is BuilderTextLayer {
    return layer.type === 'text';
}

function isEditingLayer(panelIndex: number, layerId: string): boolean {
    return (
        editingTextLayer.value?.panelIndex === panelIndex &&
        editingTextLayer.value?.layerId === layerId
    );
}

function getPanelIndexFromCanvasCoords(canvasX: number): number {
    for (let i = 0; i < panelConfigs.length; i++) {
        const pc = panelConfigs[i];
        if (canvasX >= pc.x && canvasX < pc.x + PANEL_WIDTH) {
            return i;
        }
    }
    return -1;
}

function handleDrop(e: DragEvent) {
    e.preventDefault();
    const payload = e.dataTransfer?.getData('application/json');
    if (!payload) return;
    let data: { assetId: number; category?: string };
    try {
        data = JSON.parse(payload);
    } catch {
        return;
    }
    if (typeof data.assetId !== 'number') return;

    const canvasCoords = props.screenToCanvas(e.clientX, e.clientY);
    const panelIndex = getPanelIndexFromCanvasCoords(canvasCoords.x);
    if (panelIndex < 0 || panelIndex > 2) return;

    const pc = panelConfigs[panelIndex];
    const panelX = canvasCoords.x - pc.x;
    const panelY = canvasCoords.y - pc.y;

    if (
        panelX < 0 ||
        panelX > PANEL_WIDTH ||
        panelY < 0 ||
        panelY > PANEL_HEIGHT
    )
        return;

    // Auto-detect background assets
    if (data.category === 'background') {
        props.onAddBackgroundLayer(panelIndex, data.assetId);
    } else {
        props.onAddLayer(panelIndex, data.assetId, panelX, panelY);
    }
}

function handleDragOver(e: DragEvent) {
    e.preventDefault();
    e.dataTransfer!.dropEffect = 'copy';
}

function selectLayer(panelIndex: number, layerId: string) {
    emit('update:selectedLayer', { panelIndex, layerId });
}

function handleStageClick(e: any) {
    // If clicking on empty area with text tool, create text layer
    if (props.activeTool === 'text') {
        const stage =
            stageRef.value?.getStage?.() ?? stageRef.value?.getNode?.();
        if (!stage) return;
        const pointer = stage.getPointerPosition();
        if (!pointer) return;

        // Convert stage pointer to canvas coords
        const scale = props.stageConfig.scaleX;
        const canvasX = (pointer.x - props.stageConfig.x) / scale;
        const canvasY = (pointer.y - props.stageConfig.y) / scale;

        const panelIndex = getPanelIndexFromCanvasCoords(canvasX);
        if (panelIndex < 0) return;

        const pc = panelConfigs[panelIndex];
        const panelX = canvasX - pc.x;
        const panelY = canvasY - pc.y;

        if (
            panelX >= 0 &&
            panelX <= PANEL_WIDTH &&
            panelY >= 0 &&
            panelY <= PANEL_HEIGHT
        ) {
            props.onAddTextLayer(panelIndex, panelX, panelY);
        }
        return;
    }

    // Check if we clicked on empty space (deselect)
    const clickedOnEmpty = e.target === e.target.getStage();
    if (clickedOnEmpty) {
        emit('update:selectedLayer', null);
    }
}

function handleStageBackgroundPointerdown(e: any): void {
    const stage = e.target.getStage();
    if (!stage) return;
    const target = e.target;
    const isStageOrDirectChild =
        target === stage || target.getParent?.() === stage;
    if (isStageOrDirectChild && e.evt) {
        emit('stage-background-pointerdown', e.evt);
    }
}

function handleDragEnd(
    panelIndex: number,
    layerId: string,
    node: {
        x: () => number;
        y: () => number;
        width?: () => number;
        height?: () => number;
    },
) {
    const x = node.x();
    const y = node.y();
    const w = node.width?.() ?? 0;
    const h = node.height?.() ?? 0;
    const snapped = snapToPanelEdges(x, y, w, h);
    props.onUpdateLayer(panelIndex, layerId, {
        x: snapped.x,
        y: snapped.y,
    });
}

function handleTransformEnd(
    panelIndex: number,
    layerId: string,
    node: {
        x: () => number;
        y: () => number;
        width?: () => number;
        height?: () => number;
        scaleX: () => number;
        scaleY: () => number;
        rotation: () => number;
    },
) {
    const x = node.x();
    const y = node.y();
    const w = node.width?.() ?? 0;
    const h = node.height?.() ?? 0;
    const snapped = snapToPanelEdges(x, y, w, h);
    props.onUpdateLayer(panelIndex, layerId, {
        x: snapped.x,
        y: snapped.y,
        scaleX: node.scaleX(),
        scaleY: node.scaleY(),
        rotation: node.rotation(),
    });
}

function handleTextDblClick(panelIndex: number, layer: BuilderTextLayer) {
    editingTextLayer.value = { panelIndex, layerId: layer.layerId };
    editTextValue.value = layer.text;

    const pc = panelConfigs[panelIndex];
    const scale = props.stageConfig.scaleX;

    editTextStyle.value = {
        position: 'absolute',
        left: `${(pc.x + layer.x) * scale + props.stageConfig.x}px`,
        top: `${(pc.y + layer.y) * scale + props.stageConfig.y}px`,
        width: `${layer.width * layer.scaleX * scale}px`,
        fontSize: `${layer.fontSize * scale}px`,
        fontFamily: layer.fontFamily,
        fontStyle: layer.fontStyle.includes('italic') ? 'italic' : 'normal',
        fontWeight: layer.fontStyle.includes('bold') ? 'bold' : 'normal',
        color: layer.fontColor,
        textAlign: layer.align,
        border: '2px solid hsl(var(--primary))',
        outline: 'none',
        background: 'transparent',
        padding: '0',
        margin: '0',
        overflow: 'hidden',
        resize: 'none',
        lineHeight: '1.2',
        zIndex: '1000',
    };
}

function commitTextEdit() {
    if (!editingTextLayer.value) return;
    const { panelIndex, layerId } = editingTextLayer.value;
    props.onUpdateLayer(panelIndex, layerId, { text: editTextValue.value });
    editingTextLayer.value = null;
}

function cancelTextEdit() {
    editingTextLayer.value = null;
}

function handleTextKeyDown(e: KeyboardEvent) {
    if (e.key === 'Escape') {
        cancelTextEdit();
    } else if (e.key === 'Enter' && e.ctrlKey) {
        commitTextEdit();
    }
    e.stopPropagation();
}

const selectedNodeId = computed(() =>
    props.selectedLayer
        ? `${props.selectedLayer.panelIndex}-${props.selectedLayer.layerId}`
        : null,
);

/**
 * Export the canvas at native resolution as a PNG data URL.
 */
async function captureAsDataURL(): Promise<string | null> {
    const stage = stageRef.value?.getStage?.() ?? stageRef.value?.getNode?.();
    if (!stage) return null;
    const layers = stage.getLayers?.() ?? [];
    const uiLayer = layers[1] ?? null;

    // Save current state
    const prevWidth = stage.width();
    const prevHeight = stage.height();
    const prevScaleX = stage.scaleX();
    const prevScaleY = stage.scaleY();
    const prevX = stage.x();
    const prevY = stage.y();

    // Set to native resolution, no pan/zoom
    stage.setAttrs({
        width: CANVAS_WIDTH,
        height: CANVAS_HEIGHT,
        scaleX: 1,
        scaleY: 1,
        x: 0,
        y: 0,
    });

    // Hide UI layer (transformer)
    if (uiLayer) uiLayer.visible(false);

    stage.batchDraw();
    const data = stage.toDataURL({ pixelRatio: 1 });

    // Restore
    if (uiLayer) uiLayer.visible(true);
    stage.setAttrs({
        width: prevWidth,
        height: prevHeight,
        scaleX: prevScaleX,
        scaleY: prevScaleY,
        x: prevX,
        y: prevY,
    });
    stage.batchDraw();

    return data;
}

defineExpose({ captureAsDataURL });
</script>

<template>
    <div
        class="relative h-full w-full overflow-hidden"
        @drop="handleDrop"
        @dragover="handleDragOver"
    >
        <v-stage
            ref="stageRef"
            :config="stageConfig"
            @click="handleStageClick"
            @mousedown="handleStageBackgroundPointerdown"
            :style="{
                cursor: isPanning
                    ? 'grabbing'
                    : spaceHeld
                      ? 'grab'
                      : activeTool === 'select'
                        ? 'grab'
                        : activeTool === 'text'
                          ? 'crosshair'
                          : 'default',
            }"
        >
            <!-- Content layer: panels, assets, text -->
            <v-layer>
                <!-- Black canvas fill (bleeds through as borders/gutters) -->
                <v-rect
                    :config="{
                        x: 0,
                        y: 0,
                        width: CANVAS_WIDTH,
                        height: CANVAS_HEIGHT,
                        fill: '#000000',
                        listening: false,
                    }"
                />

                <!-- Panel groups with white backgrounds -->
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
                    <!-- White panel background -->
                    <v-rect
                        :config="{
                            x: 0,
                            y: 0,
                            width: PANEL_WIDTH,
                            height: PANEL_HEIGHT,
                            fill: 'white',
                            listening: false,
                        }"
                    />

                    <!-- Asset layers -->
                    <template
                        v-for="layer in projectData.panels[panelIndex]
                            ?.layers ?? []"
                        :key="layer.layerId"
                    >
                        <BuilderCanvasAsset
                            v-if="
                                layer.visible &&
                                isAssetLayer(layer) &&
                                getAssetById(layer.assetId)
                            "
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

                        <!-- Text layers -->
                        <BuilderCanvasText
                            v-if="layer.visible && isTextLayer(layer)"
                            :ref="
                                (el: any) =>
                                    setAssetRef(panelIndex, layer.layerId, el)
                            "
                            :layer="layer"
                            :is-selected="
                                selectedNodeId ===
                                `${panelIndex}-${layer.layerId}`
                            "
                            :is-editing="
                                isEditingLayer(panelIndex, layer.layerId)
                            "
                            @click="selectLayer(panelIndex, layer.layerId)"
                            @dblclick="handleTextDblClick(panelIndex, layer)"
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
            </v-layer>

            <!-- UI layer: transformer only (hidden during export) -->
            <v-layer>
                <v-transformer
                    ref="transformerRef"
                    :config="{
                        rotateEnabled: true,
                        keepRatio: true,
                        enabledAnchors: [
                            'top-left',
                            'top-right',
                            'bottom-left',
                            'bottom-right',
                            'middle-left',
                            'middle-right',
                            'top-center',
                            'bottom-center',
                        ],
                        boundBoxFunc: (oldBox: any, newBox: any) => {
                            if (newBox.width < 10 || newBox.height < 10) {
                                return oldBox;
                            }
                            return newBox;
                        },
                    }"
                />
            </v-layer>
        </v-stage>

        <!-- Text editing overlay -->
        <textarea
            v-if="editingTextLayer"
            :value="editTextValue"
            :style="editTextStyle"
            @input="
                editTextValue = ($event.target as HTMLTextAreaElement).value
            "
            @blur="commitTextEdit"
            @keydown="handleTextKeyDown"
            ref="textEditRef"
        />
    </div>
</template>
