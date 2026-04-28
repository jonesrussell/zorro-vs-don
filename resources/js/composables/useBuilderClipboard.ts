import { ref } from 'vue';
import type { BuilderLayer, BuilderProjectData } from './useBuilderState';

export function useBuilderClipboard(
    projectData: { value: BuilderProjectData },
    addLayerFromClipboard: (panelIndex: number, layer: BuilderLayer) => void,
) {
    const clipboard = ref<{ panelIndex: number; layer: BuilderLayer } | null>(
        null,
    );

    function copy(panelIndex: number, layerId: string): void {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return;
        const layer = panel.layers.find((l) => l.layerId === layerId);
        if (!layer) return;
        clipboard.value = {
            panelIndex,
            layer: JSON.parse(JSON.stringify(layer)),
        };
    }

    function paste(panelIndex: number): BuilderLayer | null {
        if (!clipboard.value) return null;
        const layer: BuilderLayer = {
            ...JSON.parse(JSON.stringify(clipboard.value.layer)),
            x: clipboard.value.layer.x + 20,
            y: clipboard.value.layer.y + 20,
        };
        addLayerFromClipboard(panelIndex, layer);
        return layer;
    }

    function hasClipboard(): boolean {
        return clipboard.value !== null;
    }

    return {
        copy,
        paste,
        hasClipboard,
    };
}
