<script setup lang="ts">
import { Eye, EyeOff, ChevronUp, ChevronDown, Trash2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import type { BuilderPanel } from '@/composables/useBuilderState';

const props = defineProps<{
    projectData: { panels: BuilderPanel[] };
    assets: Array<{ id: number; name: string }>;
    selectedLayer: { panelIndex: number; layerId: string } | null;
    onReorder: (
        panelIndex: number,
        layerId: string,
        direction: 'up' | 'down',
    ) => void;
    onToggleVisibility: (
        panelIndex: number,
        layerId: string,
        visible: boolean,
    ) => void;
    onDelete: (panelIndex: number, layerId: string) => void;
}>();

const emit = defineEmits<{
    'update:selectedLayer': [
        value: { panelIndex: number; layerId: string } | null,
    ];
}>();

function getAssetName(assetId: number): string {
    const a = props.assets.find((x) => x.id === assetId);
    return a?.name ?? `Asset ${assetId}`;
}

function isSelected(panelIndex: number, layerId: string): boolean {
    return (
        props.selectedLayer?.panelIndex === panelIndex &&
        props.selectedLayer?.layerId === layerId
    );
}

function selectLayer(panelIndex: number, layerId: string) {
    emit('update:selectedLayer', { panelIndex, layerId });
}

const panelLabels: Record<string, string> = {
    'panel-1': 'Panel 1',
    'panel-2': 'Panel 2',
    'panel-3': 'Panel 3',
};
</script>

<template>
    <aside class="flex w-64 flex-col border-l bg-background">
        <div class="border-b p-3">
            <h2 class="font-semibold">Layers</h2>
        </div>
        <div class="flex-1 overflow-y-auto p-3">
            <div
                v-for="(panel, panelIndex) in projectData.panels"
                :key="panel.id"
                class="mb-4"
            >
                <h3
                    class="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    {{ panelLabels[panel.id] ?? panel.id }}
                </h3>
                <div class="space-y-1">
                    <div
                        v-for="(layer, layerIndex) in [...panel.layers].sort(
                            (a, b) => a.zIndex - b.zIndex,
                        )"
                        :key="layer.layerId"
                        class="flex items-center gap-1 rounded border bg-card px-2 py-1.5 text-sm"
                        :class="{
                            'ring-2 ring-primary': isSelected(
                                panelIndex,
                                layer.layerId,
                            ),
                        }"
                    >
                        <button
                            type="button"
                            class="min-w-0 flex-1 truncate text-left"
                            @click="selectLayer(panelIndex, layer.layerId)"
                        >
                            {{ getAssetName(layer.assetId) }}
                        </button>
                        <div class="flex items-center gap-0.5">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                :title="layer.visible ? 'Hide' : 'Show'"
                                @click.stop="
                                    onToggleVisibility(
                                        panelIndex,
                                        layer.layerId,
                                        !layer.visible,
                                    )
                                "
                            >
                                <Eye v-if="layer.visible" class="h-3.5 w-3.5" />
                                <EyeOff
                                    v-else
                                    class="h-3.5 w-3.5 text-muted-foreground"
                                />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                title="Move up"
                                :disabled="
                                    layerIndex >= panel.layers.length - 1
                                "
                                @click.stop="
                                    onReorder(panelIndex, layer.layerId, 'up')
                                "
                            >
                                <ChevronUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                title="Move down"
                                :disabled="layerIndex <= 0"
                                @click.stop="
                                    onReorder(panelIndex, layer.layerId, 'down')
                                "
                            >
                                <ChevronDown class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7 text-destructive hover:text-destructive"
                                title="Delete"
                                @click.stop="
                                    onDelete(panelIndex, layer.layerId)
                                "
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </div>
                </div>
                <p
                    v-if="!panel.layers.length"
                    class="py-2 text-xs text-muted-foreground"
                >
                    No layers
                </p>
            </div>
        </div>
    </aside>
</template>
