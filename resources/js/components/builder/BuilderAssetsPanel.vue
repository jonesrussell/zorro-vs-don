<script setup lang="ts">
import { Search } from 'lucide-vue-next';
import { ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';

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

const searchQuery = ref('');

const filteredAssets = computed(() => {
    if (!searchQuery.value.trim()) return props.assets;
    const q = searchQuery.value.toLowerCase();
    return props.assets.filter((a) => a.name.toLowerCase().includes(q));
});

// Group assets by category
const assetGroups = computed(() => {
    const groups: Array<{
        key: string;
        label: string;
        color?: string;
        assets: Asset[];
    }> = [];

    const assets = filteredAssets.value;

    // Backgrounds
    const backgrounds = assets.filter((a) => a.category === 'background');
    if (backgrounds.length) {
        groups.push({
            key: 'backgrounds',
            label: 'Backgrounds',
            assets: backgrounds,
        });
    }

    // Characters - sub-grouped by character
    for (const c of props.characters) {
        const charAssets = assets.filter(
            (a) => a.category === 'character' && a.character_id === c.id,
        );
        if (charAssets.length) {
            groups.push({
                key: `char-${c.id}`,
                label: c.name,
                color: c.color,
                assets: charAssets,
            });
        }
    }

    // Bubbles
    const bubbles = assets.filter((a) => a.category === 'bubble');
    if (bubbles.length) {
        groups.push({ key: 'bubbles', label: 'Bubbles', assets: bubbles });
    }

    // Effects
    const effects = assets.filter((a) => a.category === 'effect');
    if (effects.length) {
        groups.push({ key: 'effects', label: 'Effects', assets: effects });
    }

    // Props
    const propAssets = assets.filter((a) => a.category === 'prop');
    if (propAssets.length) {
        groups.push({ key: 'props', label: 'Props', assets: propAssets });
    }

    // Uncategorized (characters without character_id, etc.)
    const categorized = new Set([
        ...backgrounds.map((a) => a.id),
        ...bubbles.map((a) => a.id),
        ...effects.map((a) => a.id),
        ...propAssets.map((a) => a.id),
        ...props.characters.flatMap((c) =>
            assets
                .filter(
                    (a) =>
                        a.category === 'character' && a.character_id === c.id,
                )
                .map((a) => a.id),
        ),
    ]);
    const other = assets.filter((a) => !categorized.has(a.id));
    if (other.length) {
        groups.push({ key: 'other', label: 'Other', assets: other });
    }

    return groups;
});

function startDrag(e: DragEvent, asset: Asset) {
    e.dataTransfer!.setData(
        'application/json',
        JSON.stringify({ assetId: asset.id, category: asset.category }),
    );
    e.dataTransfer!.effectAllowed = 'copy';
}
</script>

<template>
    <aside class="flex w-64 flex-col border-r bg-background">
        <div class="border-b p-3">
            <h2 class="mb-2 font-semibold">Assets</h2>
            <div class="relative">
                <Search
                    class="absolute top-1/2 left-2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    placeholder="Search assets…"
                    class="h-7 pl-7 text-xs"
                />
            </div>
        </div>
        <div class="flex-1 overflow-y-auto p-3">
            <Collapsible
                v-for="group in assetGroups"
                :key="group.key"
                :default-open="true"
                class="mb-3"
            >
                <CollapsibleTrigger class="flex w-full items-center gap-1">
                    <ChevronRight
                        class="h-3.5 w-3.5 text-muted-foreground transition-transform [[data-state=open]>&]:rotate-90"
                    />
                    <h3
                        class="text-xs font-medium tracking-wide uppercase"
                        :style="
                            group.color ? { color: group.color } : undefined
                        "
                    >
                        {{ group.label }}
                    </h3>
                    <span class="ml-auto text-xs text-muted-foreground">{{
                        group.assets.length
                    }}</span>
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button
                            v-for="asset in group.assets"
                            :key="asset.id"
                            type="button"
                            class="flex flex-col items-center rounded-lg border bg-card p-2 text-center transition-colors hover:bg-muted/50"
                            draggable="true"
                            @dragstart="startDrag($event, asset)"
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
                </CollapsibleContent>
            </Collapsible>
            <p v-if="!assets.length" class="text-sm text-muted-foreground">
                No assets. Upload some in the Assets section.
            </p>
        </div>
    </aside>
</template>
