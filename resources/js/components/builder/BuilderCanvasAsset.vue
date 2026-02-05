<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { useImage } from 'vue-konva';
import type { BuilderLayer } from '@/composables/useBuilderState';

const props = defineProps<{
    layer: BuilderLayer;
    asset: { id: number; name: string; file_path: string };
    isSelected: boolean;
}>();

const emit = defineEmits<{
    click: [];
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

const imageUrl = `/storage/${props.asset.file_path}`;
const [image] = useImage(imageUrl);

const imageRef = ref<InstanceType<any> | null>(null);

const imageConfig = ref({
    x: props.layer.x,
    y: props.layer.y,
    width: 100,
    height: 100,
    scaleX: props.layer.scale,
    scaleY: props.layer.scale,
    rotation: props.layer.rotation,
    draggable: true,
    listening: true,
    layerId: props.layer.layerId,
});

watch(
    () => props.layer,
    (layer) => {
        imageConfig.value.x = layer.x;
        imageConfig.value.y = layer.y;
        imageConfig.value.scaleX = layer.scale;
        imageConfig.value.scaleY = layer.scale;
        imageConfig.value.rotation = layer.rotation;
        imageConfig.value.layerId = layer.layerId;
    },
    { deep: true },
);

onMounted(() => {
    if (image.value && image.value.naturalWidth) {
        const w = image.value.naturalWidth;
        const h = image.value.naturalHeight;
        const max = Math.max(w, h, 1);
        const scale = 100 / max;
        imageConfig.value.width = w * scale;
        imageConfig.value.height = h * scale;
    }
});

watch(image, (img) => {
    if (img && img.naturalWidth) {
        const w = img.naturalWidth;
        const h = img.naturalHeight;
        const max = Math.max(w, h, 1);
        const scale = 100 / max;
        imageConfig.value.width = w * scale;
        imageConfig.value.height = h * scale;
    }
});

function getNode() {
    return imageRef.value?.getNode?.();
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
    <v-image
        v-if="image"
        ref="imageRef"
        :config="{
            ...imageConfig,
            image,
            onClick: () => emit('click'),
            onDragend: onDragEnd,
            onTransformend: onTransformEnd,
        }"
    />
</template>
