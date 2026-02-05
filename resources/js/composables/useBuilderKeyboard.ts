import { onMounted, onUnmounted, ref, type Ref } from 'vue';

export type BuilderTool = 'select' | 'text';

export interface BuilderKeyboardActions {
    undo: () => void;
    redo: () => void;
    deleteSelected: () => void;
    duplicateSelected: () => void;
    copySelected: () => void;
    pasteToPanel: () => void;
    nudge: (dx: number, dy: number) => void;
}

export function useBuilderKeyboard(
    actions: BuilderKeyboardActions,
    activeTool: Ref<BuilderTool>,
) {
    const spaceHeld = ref(false);

    function handleKeyDown(e: KeyboardEvent): void {
        const target = e.target as HTMLElement;
        if (
            target.tagName === 'TEXTAREA' ||
            target.tagName === 'INPUT' ||
            target.isContentEditable
        ) {
            return;
        }

        if (e.key === ' ') {
            e.preventDefault();
            spaceHeld.value = true;
            return;
        }

        // Ctrl/Cmd shortcuts
        const mod = e.ctrlKey || e.metaKey;

        if (mod && e.key === 'z' && !e.shiftKey) {
            e.preventDefault();
            actions.undo();
            return;
        }

        if (mod && e.key === 'z' && e.shiftKey) {
            e.preventDefault();
            actions.redo();
            return;
        }

        if (mod && e.key === 'd') {
            e.preventDefault();
            actions.duplicateSelected();
            return;
        }

        if (mod && e.key === 'c') {
            e.preventDefault();
            actions.copySelected();
            return;
        }

        if (mod && e.key === 'v') {
            e.preventDefault();
            actions.pasteToPanel();
            return;
        }

        if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            actions.deleteSelected();
            return;
        }

        // Arrow key nudge
        const nudgeAmount = e.shiftKey ? 10 : 1;
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            actions.nudge(0, -nudgeAmount);
            return;
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            actions.nudge(0, nudgeAmount);
            return;
        }
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            actions.nudge(-nudgeAmount, 0);
            return;
        }
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            actions.nudge(nudgeAmount, 0);
            return;
        }

        // Tool shortcuts
        if (e.key === 'v' || e.key === 'V') {
            activeTool.value = 'select';
            return;
        }
        if (e.key === 't' || e.key === 'T') {
            activeTool.value = 'text';
            return;
        }
    }

    function handleKeyUp(e: KeyboardEvent): void {
        if (e.key === ' ') {
            spaceHeld.value = false;
        }
    }

    onMounted(() => {
        window.addEventListener('keydown', handleKeyDown);
        window.addEventListener('keyup', handleKeyUp);
    });

    onUnmounted(() => {
        window.removeEventListener('keydown', handleKeyDown);
        window.removeEventListener('keyup', handleKeyUp);
    });

    return {
        spaceHeld,
    };
}
