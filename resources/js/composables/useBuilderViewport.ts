import { ref, computed, onMounted, onUnmounted } from 'vue';

const MIN_ZOOM = 0.1;
const MAX_ZOOM = 5;
const ZOOM_STEP = 1.1;

export function useBuilderViewport(canvasWidth: number, canvasHeight: number) {
    const containerRef = ref<HTMLElement | null>(null);
    const baseScale = ref(1);
    const userZoom = ref(1);
    const panOffset = ref({ x: 0, y: 0 });
    const isPanning = ref(false);
    const panStart = ref({ x: 0, y: 0 });

    const effectiveScale = computed(() => baseScale.value * userZoom.value);

    const stageConfig = computed(() => ({
        width: containerRef.value?.clientWidth ?? canvasWidth,
        height: containerRef.value?.clientHeight ?? canvasHeight,
        scaleX: effectiveScale.value,
        scaleY: effectiveScale.value,
        x: panOffset.value.x,
        y: panOffset.value.y,
    }));

    const zoomPercent = computed(() => Math.round(userZoom.value * 100));

    function fitToView(): void {
        if (!containerRef.value) return;
        const w = containerRef.value.clientWidth;
        const h = containerRef.value.clientHeight;
        baseScale.value = Math.min(w / canvasWidth, h / canvasHeight, 1);
        userZoom.value = 1;
        // Center the canvas
        const scaledW = canvasWidth * baseScale.value;
        const scaledH = canvasHeight * baseScale.value;
        panOffset.value = {
            x: (w - scaledW) / 2,
            y: (h - scaledH) / 2,
        };
    }

    function zoomIn(): void {
        userZoom.value = Math.min(
            userZoom.value * ZOOM_STEP,
            MAX_ZOOM / baseScale.value,
        );
    }

    function zoomOut(): void {
        userZoom.value = Math.max(
            userZoom.value / ZOOM_STEP,
            MIN_ZOOM / baseScale.value,
        );
    }

    function handleWheel(e: WheelEvent): void {
        e.preventDefault();
        const oldScale = effectiveScale.value;
        const pointer = {
            x:
                e.clientX -
                (containerRef.value?.getBoundingClientRect().left ?? 0),
            y:
                e.clientY -
                (containerRef.value?.getBoundingClientRect().top ?? 0),
        };

        const direction = e.deltaY < 0 ? 1 : -1;
        const factor = direction > 0 ? ZOOM_STEP : 1 / ZOOM_STEP;
        const newUserZoom = Math.min(
            Math.max(userZoom.value * factor, MIN_ZOOM / baseScale.value),
            MAX_ZOOM / baseScale.value,
        );
        const newScale = baseScale.value * newUserZoom;

        // Zoom toward cursor
        const mousePointTo = {
            x: (pointer.x - panOffset.value.x) / oldScale,
            y: (pointer.y - panOffset.value.y) / oldScale,
        };

        userZoom.value = newUserZoom;
        panOffset.value = {
            x: pointer.x - mousePointTo.x * newScale,
            y: pointer.y - mousePointTo.y * newScale,
        };
    }

    function startPan(e: MouseEvent): void {
        isPanning.value = true;
        panStart.value = {
            x: e.clientX - panOffset.value.x,
            y: e.clientY - panOffset.value.y,
        };
    }

    function movePan(e: MouseEvent): void {
        if (!isPanning.value) return;
        panOffset.value = {
            x: e.clientX - panStart.value.x,
            y: e.clientY - panStart.value.y,
        };
    }

    function endPan(): void {
        isPanning.value = false;
    }

    function handleResize(): void {
        fitToView();
    }

    onMounted(() => {
        fitToView();
        window.addEventListener('resize', handleResize);
    });

    onUnmounted(() => {
        window.removeEventListener('resize', handleResize);
    });

    /** Convert screen coordinates to canvas coordinates accounting for pan/zoom */
    function screenToCanvas(
        screenX: number,
        screenY: number,
    ): { x: number; y: number } {
        const rect = containerRef.value?.getBoundingClientRect();
        if (!rect) return { x: screenX, y: screenY };
        const scale = effectiveScale.value;
        return {
            x: (screenX - rect.left - panOffset.value.x) / scale,
            y: (screenY - rect.top - panOffset.value.y) / scale,
        };
    }

    return {
        containerRef,
        baseScale,
        userZoom,
        panOffset,
        isPanning,
        effectiveScale,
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
    };
}
