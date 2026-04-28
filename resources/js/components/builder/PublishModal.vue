<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    open: boolean;
    comicTitle: string;
}>();

const emit = defineEmits<{
    close: [];
    publish: [payload: { publishNow: boolean; scheduledAt?: string }];
}>();

const publishNow = ref(true);
const scheduledAt = ref('');

watch(
    () => props.open,
    (open) => {
        if (open) {
            publishNow.value = true;
            const d = new Date();
            d.setMinutes(0, 0, 0);
            d.setDate(d.getDate() + 1);
            scheduledAt.value = d.toISOString().slice(0, 16);
        }
    },
);

function submit() {
    if (publishNow.value) {
        emit('publish', { publishNow: true });
    } else {
        if (!scheduledAt.value) return;
        emit('publish', {
            publishNow: false,
            scheduledAt: new Date(scheduledAt.value).toISOString(),
        });
    }
    emit('close');
}
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => !v && emit('close')">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Publish comic</DialogTitle>
                <DialogDescription>
                    Publish "{{ comicTitle }}" now or schedule for later.
                </DialogDescription>
            </DialogHeader>
            <div class="grid gap-4 py-4">
                <div class="flex items-center space-x-2">
                    <input
                        id="publish-now"
                        v-model="publishNow"
                        type="radio"
                        :value="true"
                        class="h-4 w-4"
                    />
                    <Label for="publish-now" class="cursor-pointer font-normal"
                        >Publish now</Label
                    >
                </div>
                <div class="flex items-center space-x-2">
                    <input
                        id="publish-schedule"
                        v-model="publishNow"
                        type="radio"
                        :value="false"
                        class="h-4 w-4"
                    />
                    <Label
                        for="publish-schedule"
                        class="cursor-pointer font-normal"
                    >
                        Schedule for
                    </Label>
                </div>
                <div v-if="!publishNow" class="ml-6">
                    <Input
                        v-model="scheduledAt"
                        type="datetime-local"
                        class="w-full"
                    />
                </div>
            </div>
            <DialogFooter>
                <Button variant="outline" @click="emit('close')">Cancel</Button>
                <Button @click="submit" :disabled="!publishNow && !scheduledAt">
                    Publish
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
