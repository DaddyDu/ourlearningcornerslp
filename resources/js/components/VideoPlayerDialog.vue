<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    open: boolean;
    title: string;
    src: string | null;
    downloadUrl?: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle class="text-[#1A3668]">{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">
                    In-browser video player
                </DialogDescription>
            </DialogHeader>

            <div v-if="src" class="space-y-3">
                <video
                    :key="src"
                    :src="src"
                    controls
                    controlsList="nodownload"
                    playsinline
                    preload="metadata"
                    class="max-h-[70vh] w-full rounded-2xl bg-black shadow-sm"
                    @contextmenu.prevent
                >
                    Your browser does not support HTML5 video playback.
                </video>
            </div>
        </DialogContent>
    </Dialog>
</template>
