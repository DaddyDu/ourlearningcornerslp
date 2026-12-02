<script setup lang="ts">
import { Download } from '@lucide/vue';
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
        <DialogContent class="max-h-[90vh] overflow-y-auto border-[#E8E2D6] bg-[#FDFBF7] sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle class="text-[#1F2D2B]">{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">
                    In-browser video player
                </DialogDescription>
            </DialogHeader>

            <div v-if="src" class="space-y-3">
                <video
                    :key="src"
                    :src="src"
                    controls
                    playsinline
                    preload="metadata"
                    class="max-h-[70vh] w-full rounded-2xl bg-black shadow-sm"
                >
                    Your browser does not support HTML5 video playback.
                </video>

                <div v-if="downloadUrl" class="flex justify-end">
                    <a
                        :href="downloadUrl"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#DCD5C8] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#1F2D2B] transition hover:bg-[#F7F3EA]"
                    >
                        <Download class="h-3.5 w-3.5" />
                        <span>Download Video</span>
                    </a>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
