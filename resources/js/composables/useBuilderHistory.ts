import { ref, computed, type Ref } from 'vue';
import type { BuilderProjectData } from './useBuilderState';

const MAX_HISTORY = 50;

export function useBuilderHistory(projectData: Ref<BuilderProjectData>) {
    const undoStack = ref<string[]>([]);
    const redoStack = ref<string[]>([]);

    const canUndo = computed(() => undoStack.value.length > 0);
    const canRedo = computed(() => redoStack.value.length > 0);

    function snapshot(): void {
        const json = JSON.stringify(projectData.value);
        undoStack.value.push(json);
        if (undoStack.value.length > MAX_HISTORY) {
            undoStack.value.shift();
        }
        redoStack.value = [];
    }

    function undo(): void {
        if (!undoStack.value.length) return;
        const current = JSON.stringify(projectData.value);
        redoStack.value.push(current);
        const previous = undoStack.value.pop()!;
        projectData.value = JSON.parse(previous);
    }

    function redo(): void {
        if (!redoStack.value.length) return;
        const current = JSON.stringify(projectData.value);
        undoStack.value.push(current);
        const next = redoStack.value.pop()!;
        projectData.value = JSON.parse(next);
    }

    return {
        canUndo,
        canRedo,
        snapshot,
        undo,
        redo,
    };
}
