<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    open: boolean;
    title: string;
    description: string;
    processing?: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="border-[#E8E2D6] bg-[#FDFBF7] sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-[#1F2D2B]">{{ title }}</DialogTitle>
                <DialogDescription class="text-sm text-[#52635E]">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 sm:justify-end">
                <button
                    type="button"
                    :disabled="processing"
                    class="rounded-full border border-[#DCD5C8] bg-white px-4 py-2 text-xs font-semibold text-[#3B4C48] transition hover:bg-[#F7F3EA] disabled:opacity-60"
                    @click="emit('update:open', false)"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="processing"
                    class="rounded-full bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                    @click="emit('confirm')"
                >
                    {{ processing ? 'Deleting...' : 'Yes, Delete' }}
                </button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
