<script setup lang="ts">
import {
    AlignLeft,
    AlignCenter,
    AlignRight,
    Bold,
    Italic,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    BuilderLayer,
    BuilderTextLayer,
    LayerUpdates,
} from '@/composables/useBuilderState';

const props = defineProps<{
    layer: BuilderLayer | null;
}>();

const emit = defineEmits<{
    'update-property': [updates: LayerUpdates];
}>();

const isText = computed(() => props.layer?.type === 'text');
const textLayer = computed(() =>
    isText.value ? (props.layer as BuilderTextLayer) : null,
);

function update(key: string, value: unknown) {
    emit('update-property', { [key]: value } as LayerUpdates);
}

function updateNumber(key: string, event: Event) {
    const val = parseFloat((event.target as HTMLInputElement).value);
    if (!isNaN(val)) {
        update(key, val);
    }
}

function toggleFontStyle(style: 'bold' | 'italic') {
    if (!textLayer.value) return;
    const current = textLayer.value.fontStyle;
    const parts = current.split(' ').filter(Boolean);
    const idx = parts.indexOf(style);
    if (idx >= 0) {
        parts.splice(idx, 1);
    } else {
        parts.push(style);
    }
    update('fontStyle', parts.join(' ') || 'normal');
}

function hasFontStyle(style: string): boolean {
    return textLayer.value?.fontStyle.includes(style) ?? false;
}
</script>

<template>
    <div class="border-b p-3">
        <h2 class="mb-2 font-semibold">Properties</h2>

        <div v-if="!layer" class="text-sm text-muted-foreground">
            Select a layer to edit properties
        </div>

        <div v-else class="space-y-3">
            <!-- Position -->
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <Label class="text-xs">X</Label>
                    <Input
                        type="number"
                        :model-value="layer.x"
                        class="h-7 text-xs"
                        @change="updateNumber('x', $event)"
                    />
                </div>
                <div>
                    <Label class="text-xs">Y</Label>
                    <Input
                        type="number"
                        :model-value="layer.y"
                        class="h-7 text-xs"
                        @change="updateNumber('y', $event)"
                    />
                </div>
            </div>

            <!-- Scale -->
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <Label class="text-xs">Scale X</Label>
                    <Input
                        type="number"
                        step="0.1"
                        :model-value="layer.scaleX.toFixed(2)"
                        class="h-7 text-xs"
                        @change="updateNumber('scaleX', $event)"
                    />
                </div>
                <div>
                    <Label class="text-xs">Scale Y</Label>
                    <Input
                        type="number"
                        step="0.1"
                        :model-value="layer.scaleY.toFixed(2)"
                        class="h-7 text-xs"
                        @change="updateNumber('scaleY', $event)"
                    />
                </div>
            </div>

            <!-- Rotation & Opacity -->
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <Label class="text-xs">Rotation</Label>
                    <Input
                        type="number"
                        :model-value="Math.round(layer.rotation)"
                        class="h-7 text-xs"
                        @change="updateNumber('rotation', $event)"
                    />
                </div>
                <div>
                    <Label class="text-xs">Opacity</Label>
                    <Input
                        type="number"
                        step="0.1"
                        min="0"
                        max="1"
                        :model-value="layer.opacity.toFixed(1)"
                        class="h-7 text-xs"
                        @change="updateNumber('opacity', $event)"
                    />
                </div>
            </div>

            <!-- Text-specific properties -->
            <template v-if="isText && textLayer">
                <div>
                    <Label class="text-xs">Text</Label>
                    <textarea
                        :value="textLayer.text"
                        rows="2"
                        class="flex w-full rounded-md border border-input bg-transparent px-3 py-1 text-xs shadow-xs transition-[color,box-shadow] placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        @input="
                            update(
                                'text',
                                ($event.target as HTMLTextAreaElement).value,
                            )
                        "
                    />
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <Label class="text-xs">Font Size</Label>
                        <Input
                            type="number"
                            min="8"
                            max="200"
                            :model-value="textLayer.fontSize"
                            class="h-7 text-xs"
                            @change="updateNumber('fontSize', $event)"
                        />
                    </div>
                    <div>
                        <Label class="text-xs">Color</Label>
                        <Input
                            type="color"
                            :model-value="textLayer.fontColor"
                            class="h-7 p-0.5 text-xs"
                            @input="
                                update(
                                    'fontColor',
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                        />
                    </div>
                </div>

                <div>
                    <Label class="text-xs">Font Family</Label>
                    <select
                        :value="textLayer.fontFamily"
                        class="flex h-7 w-full rounded-md border border-input bg-transparent px-2 text-xs shadow-xs focus-visible:border-ring focus-visible:outline-none"
                        @change="
                            update(
                                'fontFamily',
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option value="Arial">Arial</option>
                        <option value="Impact">Impact</option>
                        <option value="Comic Sans MS">Comic Sans MS</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Courier New">Courier New</option>
                        <option value="Verdana">Verdana</option>
                    </select>
                </div>

                <!-- Style & Alignment -->
                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-0.5">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{ 'bg-accent': hasFontStyle('bold') }"
                            @click="toggleFontStyle('bold')"
                        >
                            <Bold class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{ 'bg-accent': hasFontStyle('italic') }"
                            @click="toggleFontStyle('italic')"
                        >
                            <Italic class="h-3.5 w-3.5" />
                        </Button>
                    </div>

                    <div class="h-5 w-px bg-border" />

                    <div class="flex items-center gap-0.5">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{ 'bg-accent': textLayer.align === 'left' }"
                            @click="update('align', 'left')"
                        >
                            <AlignLeft class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{
                                'bg-accent': textLayer.align === 'center',
                            }"
                            @click="update('align', 'center')"
                        >
                            <AlignCenter class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :class="{
                                'bg-accent': textLayer.align === 'right',
                            }"
                            @click="update('align', 'right')"
                        >
                            <AlignRight class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
