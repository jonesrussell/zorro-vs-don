<script setup lang="ts">
import {
    MousePointer2,
    Type,
    ZoomIn,
    ZoomOut,
    Maximize,
    Undo2,
    Redo2,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { BuilderTool } from '@/composables/useBuilderKeyboard';

defineProps<{
    activeTool: BuilderTool;
    zoomPercent: number;
    canUndo: boolean;
    canRedo: boolean;
}>();

const emit = defineEmits<{
    'update:activeTool': [tool: BuilderTool];
    zoomIn: [];
    zoomOut: [];
    fitToView: [];
    undo: [];
    redo: [];
}>();
</script>

<template>
    <div class="flex items-center gap-1 border-b bg-background px-3 py-1.5">
        <!-- Tool group -->
        <TooltipProvider :delay-duration="300">
            <div class="flex items-center gap-0.5">
                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{ 'bg-accent': activeTool === 'select' }"
                            @click="emit('update:activeTool', 'select')"
                        >
                            <MousePointer2 class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Select (V)</TooltipContent>
                </Tooltip>

                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{ 'bg-accent': activeTool === 'text' }"
                            @click="emit('update:activeTool', 'text')"
                        >
                            <Type class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Text (T)</TooltipContent>
                </Tooltip>
            </div>

            <!-- Separator -->
            <div class="mx-2 h-5 w-px bg-border" />

            <!-- Zoom group -->
            <div class="flex items-center gap-0.5">
                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            @click="emit('zoomOut')"
                        >
                            <ZoomOut class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Zoom Out</TooltipContent>
                </Tooltip>

                <span
                    class="w-12 text-center text-xs text-muted-foreground tabular-nums"
                >
                    {{ zoomPercent }}%
                </span>

                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            @click="emit('zoomIn')"
                        >
                            <ZoomIn class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Zoom In</TooltipContent>
                </Tooltip>

                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            @click="emit('fitToView')"
                        >
                            <Maximize class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Fit to View</TooltipContent>
                </Tooltip>
            </div>

            <!-- Separator -->
            <div class="mx-2 h-5 w-px bg-border" />

            <!-- History group -->
            <div class="flex items-center gap-0.5">
                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :disabled="!canUndo"
                            @click="emit('undo')"
                        >
                            <Undo2 class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Undo (Ctrl+Z)</TooltipContent>
                </Tooltip>

                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :disabled="!canRedo"
                            @click="emit('redo')"
                        >
                            <Redo2 class="h-4 w-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Redo (Ctrl+Shift+Z)</TooltipContent>
                </Tooltip>
            </div>
        </TooltipProvider>
    </div>
</template>
