<script setup lang="ts">
import { computed } from 'vue';

interface Asset {
    id: number;
    name: string;
    file_path: string;
    category?: string;
    character_id?: number | null;
    character?: { id: number; name: string; color: string } | null;
    tags?: { name: string }[];
}

interface Character {
    id: number;
    name: string;
    color: string;
}

const props = defineProps<{
    assets: Asset[];
    characters: Character[];
}>();

const assetsByCharacter = computed(() => {
    const withChar: Array<{ character: Character | null; assets: Asset[] }> =
        [];
    const noCharacter = props.assets.filter((a) => !a.character_id);
    const withCharacter = props.assets.filter((a) => a.character_id);
    const byChar = new Map<number, Asset[]>();
    for (const a of withCharacter) {
        const id = a.character_id!;
        if (!byChar.has(id)) byChar.set(id, []);
        byChar.get(id)!.push(a);
    }
    for (const c of props.characters) {
        const list = byChar.get(c.id) ?? [];
        if (list.length) withChar.push({ character: c, assets: list });
    }
    if (noCharacter.length)
        withChar.push({ character: null, assets: noCharacter });
    return withChar;
});

function startDrag(e: DragEvent, assetId: number) {
    e.dataTransfer!.setData('application/json', JSON.stringify({ assetId }));
    e.dataTransfer!.effectAllowed = 'copy';
}
</script>

<template>
    <aside class="flex w-64 flex-col border-r bg-background">
        <div class="border-b p-3">
            <h2 class="font-semibold">Assets</h2>
        </div>
        <div class="flex-1 overflow-y-auto p-3">
            <div
                v-for="group in assetsByCharacter"
                :key="group.character?.id ?? 'none'"
                class="mb-4"
            >
                <h3
                    class="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    :style="
                        group.character
                            ? { color: group.character.color }
                            : undefined
                    "
                >
                    {{ group.character?.name ?? 'Other' }}
                </h3>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="asset in group.assets"
                        :key="asset.id"
                        type="button"
                        class="flex flex-col items-center rounded-lg border bg-card p-2 text-center transition-colors hover:bg-muted/50"
                        draggable="true"
                        @dragstart="startDrag($event, asset.id)"
                    >
                        <div
                            class="aspect-square w-full overflow-hidden rounded border bg-muted"
                        >
                            <img
                                v-if="asset.file_path"
                                :src="`/storage/${asset.file_path}`"
                                :alt="asset.name"
                                class="h-full w-full object-contain"
                                draggable="false"
                            />
                        </div>
                        <span class="mt-1 truncate text-xs">{{
                            asset.name
                        }}</span>
                    </button>
                </div>
            </div>
            <p v-if="!assets.length" class="text-sm text-muted-foreground">
                No assets. Upload some in the Assets section.
            </p>
        </div>
    </aside>
</template>
