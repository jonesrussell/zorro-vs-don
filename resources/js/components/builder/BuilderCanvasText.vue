<script setup lang="ts">
import { ref, watch } from 'vue';
import type { BuilderTextLayer } from '@/composables/useBuilderState';

const props = defineProps<{
    layer: BuilderTextLayer;
    isSelected: boolean;
    isEditing: boolean;
}>();

const emit = defineEmits<{
    click: [];
    dblclick: [];
    dragend: [node: { x: () => number; y: () => number }];
    transformend: [
        node: {
            x: () => number;
            y: () => number;
            scaleX: () => number;
            scaleY: () => number;
            rotation: () => number;
        },
    ];
}>();

const textRef = ref<InstanceType<any> | null>(null);

const textConfig = ref({
    x: props.layer.x,
    y: props.layer.y,
    text: props.layer.text,
    fontSize: props.layer.fontSize,
    fontFamily: props.layer.fontFamily,
    fontStyle: props.layer.fontStyle,
    fill: props.layer.fontColor,
    align: props.layer.align,
    width: props.layer.width,
    scaleX: props.layer.scaleX,
    scaleY: props.layer.scaleY,
    rotation: props.layer.rotation,
    opacity: props.layer.opacity,
    draggable: true,
    listening: true,
    layerId: props.layer.layerId,
});

watch(
    () => props.layer,
    (layer) => {
        textConfig.value.x = layer.x;
        textConfig.value.y = layer.y;
        textConfig.value.text = layer.text;
        textConfig.value.fontSize = layer.fontSize;
        textConfig.value.fontFamily = layer.fontFamily;
        textConfig.value.fontStyle = layer.fontStyle;
        textConfig.value.fill = layer.fontColor;
        textConfig.value.align = layer.align;
        textConfig.value.width = layer.width;
        textConfig.value.scaleX = layer.scaleX;
        textConfig.value.scaleY = layer.scaleY;
        textConfig.value.rotation = layer.rotation;
        textConfig.value.opacity = layer.opacity;
        textConfig.value.layerId = layer.layerId;
    },
    { deep: true },
);

function getNode() {
    return textRef.value?.getNode?.();
}

function onDragEnd() {
    const node = getNode();
    if (node) emit('dragend', node);
}

function onTransformEnd() {
    const node = getNode();
    if (node) emit('transformend', node);
}

defineExpose({ getNode });
</script>

<template>
    <v-text
        v-if="!isEditing"
        ref="textRef"
        :config="{
            ...textConfig,
            onClick: () => emit('click'),
            onDblclick: () => emit('dblclick'),
            onDragend: onDragEnd,
            onTransformend: onTransformEnd,
        }"
    />
</template>
