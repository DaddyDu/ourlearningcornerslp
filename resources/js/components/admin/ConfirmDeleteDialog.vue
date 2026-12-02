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
        <DialogContent class="border-[#DCE7F0] bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-[#1A3668]">{{ title }}</DialogTitle>
                <DialogDescription class="text-sm text-[#475569]">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 sm:justify-end">
                <button
                    type="button"
                    :disabled="processing"
                    class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:opacity-60"
                    @click="emit('update:open', false)"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="processing"
                    class="rounded-full bg-[#E11D48] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#BE123C] disabled:opacity-60"
                    @click="emit('confirm')"
                >
                    {{ processing ? 'Deleting...' : 'Yes, Delete' }}
                </button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
