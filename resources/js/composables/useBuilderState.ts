import { ref, type Ref } from 'vue';

export interface BuilderAssetLayer {
    layerId: string;
    type: 'asset';
    assetId: number;
    x: number;
    y: number;
    scaleX: number;
    scaleY: number;
    rotation: number;
    opacity: number;
    zIndex: number;
    visible: boolean;
}

export interface BuilderTextLayer {
    layerId: string;
    type: 'text';
    text: string;
    fontFamily: string;
    fontSize: number;
    fontColor: string;
    fontStyle: string;
    align: 'left' | 'center' | 'right';
    x: number;
    y: number;
    width: number;
    height: number;
    scaleX: number;
    scaleY: number;
    rotation: number;
    opacity: number;
    zIndex: number;
    visible: boolean;
}

export type BuilderLayer = BuilderAssetLayer | BuilderTextLayer;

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
    const type = l.type === 'text' ? 'text' : 'asset';

    // Backward compatibility: migrate single `scale` to `scaleX`/`scaleY`
    const scaleX = Number(l.scaleX ?? l.scale ?? 1);
    const scaleY = Number(l.scaleY ?? l.scale ?? 1);

    const base = {
        layerId: (l.layerId as string) ?? uuid(),
        x: Number(l.x ?? 0),
        y: Number(l.y ?? 0),
        scaleX,
        scaleY,
        rotation: Number(l.rotation ?? 0),
        opacity: Number(l.opacity ?? 1),
        zIndex: Number(l.zIndex ?? 0),
        visible: l.visible !== false,
    };

    if (type === 'text') {
        return {
            ...base,
            type: 'text',
            text: (l.text as string) ?? '',
            fontFamily: (l.fontFamily as string) ?? 'Arial',
            fontSize: Number(l.fontSize ?? 24),
            fontColor: (l.fontColor as string) ?? '#000000',
            fontStyle: (l.fontStyle as string) ?? 'normal',
            align: ['left', 'center', 'right'].includes(l.align as string)
                ? (l.align as 'left' | 'center' | 'right')
                : 'left',
            width: Number(l.width ?? 200),
            height: Number(l.height ?? 40),
        };
    }

    return {
        ...base,
        type: 'asset',
        assetId: Number(l.assetId),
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

export type LayerUpdates = Partial<
    Pick<
        BuilderAssetLayer & BuilderTextLayer,
        | 'x'
        | 'y'
        | 'scaleX'
        | 'scaleY'
        | 'rotation'
        | 'opacity'
        | 'zIndex'
        | 'visible'
        | 'text'
        | 'fontFamily'
        | 'fontSize'
        | 'fontColor'
        | 'fontStyle'
        | 'align'
        | 'width'
        | 'height'
    >
>;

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
    ): BuilderAssetLayer {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) throw new Error(`Invalid panel index: ${panelIndex}`);
        const zIndex = getNextZIndex(panelIndex);
        const layer: BuilderAssetLayer = {
            layerId: uuid(),
            type: 'asset',
            assetId,
            x,
            y,
            scaleX: 1,
            scaleY: 1,
            rotation: 0,
            opacity: 1,
            zIndex,
            visible: true,
        };
        panel.layers.push(layer);
        return layer;
    }

    function addTextLayer(
        panelIndex: number,
        x: number,
        y: number,
    ): BuilderTextLayer {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) throw new Error(`Invalid panel index: ${panelIndex}`);
        const zIndex = getNextZIndex(panelIndex);
        const layer: BuilderTextLayer = {
            layerId: uuid(),
            type: 'text',
            text: 'Text',
            fontFamily: 'Arial',
            fontSize: 24,
            fontColor: '#000000',
            fontStyle: 'normal',
            align: 'left',
            x,
            y,
            width: 200,
            height: 40,
            scaleX: 1,
            scaleY: 1,
            rotation: 0,
            opacity: 1,
            zIndex,
            visible: true,
        };
        panel.layers.push(layer);
        return layer;
    }

    function addBackgroundLayer(
        panelIndex: number,
        assetId: number,
    ): BuilderAssetLayer {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) throw new Error(`Invalid panel index: ${panelIndex}`);
        // Remove any existing background (zIndex 0 asset layers at position 0,0)
        panel.layers = panel.layers.filter(
            (l) =>
                l.zIndex !== 0 || l.type !== 'asset' || l.x !== 0 || l.y !== 0,
        );
        const layer: BuilderAssetLayer = {
            layerId: uuid(),
            type: 'asset',
            assetId,
            x: 0,
            y: 0,
            scaleX: 1,
            scaleY: 1,
            rotation: 0,
            opacity: 1,
            zIndex: 0,
            visible: true,
        };
        panel.layers.unshift(layer);
        return layer;
    }

    function updateLayer(
        panelIndex: number,
        layerIndex: number,
        updates: LayerUpdates,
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

    function getLayerById(
        panelIndex: number,
        layerId: string,
    ): BuilderLayer | undefined {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return undefined;
        return panel.layers.find((l) => l.layerId === layerId);
    }

    function updateLayerById(
        panelIndex: number,
        layerId: string,
        updates: LayerUpdates,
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

    function duplicateLayer(
        panelIndex: number,
        layerId: string,
    ): BuilderLayer | null {
        const panel = projectData.value.panels[panelIndex];
        if (!panel) return null;
        const source = panel.layers.find((l) => l.layerId === layerId);
        if (!source) return null;
        const zIndex = getNextZIndex(panelIndex);
        const clone: BuilderLayer = {
            ...JSON.parse(JSON.stringify(source)),
            layerId: uuid(),
            x: source.x + 20,
            y: source.y + 20,
            zIndex,
        };
        panel.layers.push(clone);
        return clone;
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
        addTextLayer,
        addBackgroundLayer,
        updateLayer,
        updateLayerById,
        removeLayer,
        duplicateLayer,
        getLayerById,
        reorderLayer,
        setLayerVisibility,
        findLayerIndex,
    };
}
