import { ref, type Ref } from 'vue';

export interface BuilderLayer {
    layerId: string;
    type: 'asset';
    assetId: number;
    x: number;
    y: number;
    scale: number;
    rotation: number;
    zIndex: number;
    visible: boolean;
}

export interface BuilderPanel {
    id: 'panel-1' | 'panel-2' | 'panel-3';
    layers: BuilderLayer[];
}

export interface BuilderProjectData {
    panels: BuilderPanel[];
}

function uuid(): string {
    return (
        crypto.randomUUID?.() ??
        `layer-${Date.now()}-${Math.random().toString(36).slice(2)}`
    );
}

function ensureLayerShape(layer: unknown): BuilderLayer {
    const l = layer as Record<string, unknown>;
    return {
        layerId: (l.layerId as string) ?? uuid(),
        type: 'asset',
        assetId: Number(l.assetId),
        x: Number(l.x ?? 0),
        y: Number(l.y ?? 0),
        scale: Number(l.scale ?? 1),
        rotation: Number(l.rotation ?? 0),
        zIndex: Number(l.zIndex ?? 0),
        visible: l.visible !== false,
    };
}

function ensurePanelsShape(
    projectData:
        | BuilderProjectData
        | Record<string, unknown>
        | null
        | undefined,
): BuilderProjectData {
    const panels =
        (projectData as BuilderProjectData | undefined)?.panels ?? [];
    const ids: Array<'panel-1' | 'panel-2' | 'panel-3'> = [
        'panel-1',
        'panel-2',
        'panel-3',
    ];
    return {
        panels: ids.map((id) => {
            const existing = panels.find((p) => p.id === id);
            return {
                id,
                layers: (existing?.layers ?? []).map((l) =>
                    ensureLayerShape(l),
                ),
            };
        }),
    };
}

export function useBuilderState(
    initialProjectData:
        | BuilderProjectData
        | Record<string, unknown>
        | null
        | undefined,
) {
    const projectData: Ref<BuilderProjectData> = ref(
        ensurePanelsShape(initialProjectData),
    );

    function getNextZIndex(panelIndex: number): number {
        const layers = projectData.value.panels[panelIndex]?.layers ?? [];
        if (layers.length === 0) return 0;
        return Math.max(...layers.map((l) => l.zIndex), -1) + 1;
    }

    function addLayer(
        panelIndex: number,
        assetId: number,
        x: number,
        y: number,
    ): BuilderLayer {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) throw new Error(`Invalid panel index: ${panelIndex}`);
        const zIndex = getNextZIndex(panelIndex);
        const layer: BuilderLayer = {
            layerId: uuid(),
            type: 'asset',
            assetId,
            x,
            y,
            scale: 1,
            rotation: 0,
            zIndex,
            visible: true,
        };
        panel.layers.push(layer);
        return layer;
    }

    function updateLayer(
        panelIndex: number,
        layerIndex: number,
        updates: Partial<
            Pick<
                BuilderLayer,
                'x' | 'y' | 'scale' | 'rotation' | 'zIndex' | 'visible'
            >
        >,
    ): void {
        const panel = projectData.value.panels[panelIndex];
        const layer = panel?.layers[layerIndex];
        if (!layer) return;
        Object.assign(layer, updates);
    }

    function findLayerIndex(panelIndex: number, layerId: string): number {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return -1;
        return panel.layers.findIndex((l) => l.layerId === layerId);
    }

    function updateLayerById(
        panelIndex: number,
        layerId: string,
        updates: Partial<
            Pick<
                BuilderLayer,
                'x' | 'y' | 'scale' | 'rotation' | 'zIndex' | 'visible'
            >
        >,
    ): void {
        const idx = findLayerIndex(panelIndex, layerId);
        if (idx >= 0) updateLayer(panelIndex, idx, updates);
    }

    function removeLayer(panelIndex: number, layerId: string): void {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return;
        const i = panel.layers.findIndex((l) => l.layerId === layerId);
        if (i >= 0) panel.layers.splice(i, 1);
    }

    function reorderLayer(
        panelIndex: number,
        layerId: string,
        direction: 'up' | 'down',
    ): void {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return;
        const i = panel.layers.findIndex((l) => l.layerId === layerId);
        if (i < 0) return;
        const layers = [...panel.layers];
        const j = direction === 'up' ? i + 1 : i - 1;
        if (j < 0 || j >= layers.length) return;
        [layers[i], layers[j]] = [layers[j], layers[i]];
        layers.forEach((l, idx) => (l.zIndex = idx));
        panel.layers = layers;
    }

    function setLayerVisibility(
        panelIndex: number,
        layerId: string,
        visible: boolean,
    ): void {
        updateLayerById(panelIndex, layerId, { visible });
    }

    return {
        projectData,
        addLayer,
        updateLayer,
        updateLayerById,
        removeLayer,
        reorderLayer,
        setLayerVisibility,
        findLayerIndex,
    };
}
