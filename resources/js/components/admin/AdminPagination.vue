<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';

defineProps<{
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    itemLabel?: string;
}>();

const emit = defineEmits<{
    change: [page: number];
}>();
</script>

<template>
    <div
        v-if="total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-[#F0EBE1] px-5 py-3.5 text-xs text-[#52635E]"
    >
        <p>
            Showing
            <span class="font-semibold text-[#1F2D2B]">{{ from ?? 0 }}</span>
            to
            <span class="font-semibold text-[#1F2D2B]">{{ to ?? 0 }}</span>
            of
            <span class="font-semibold text-[#1F2D2B]">{{ total.toLocaleString() }}</span>
            {{ itemLabel ?? 'records' }}
        </p>

        <div v-if="lastPage > 1" class="flex items-center gap-1.5">
            <button
                type="button"
                :disabled="currentPage <= 1"
                class="inline-flex h-8 items-center gap-1 rounded-full border border-[#DCD5C8] bg-white px-3 font-semibold text-[#1F2D2B] transition hover:bg-[#F7F3EA] disabled:cursor-not-allowed disabled:opacity-45"
                @click="emit('change', currentPage - 1)"
            >
                <ChevronLeft class="h-3.5 w-3.5" />
                <span>Prev</span>
            </button>

            <span class="px-2 font-medium text-[#1F2D2B]">
                Page {{ currentPage }} of {{ lastPage }}
            </span>

            <button
                type="button"
                :disabled="currentPage >= lastPage"
                class="inline-flex h-8 items-center gap-1 rounded-full border border-[#DCD5C8] bg-white px-3 font-semibold text-[#1F2D2B] transition hover:bg-[#F7F3EA] disabled:cursor-not-allowed disabled:opacity-45"
                @click="emit('change', currentPage + 1)"
            >
                <span>Next</span>
                <ChevronRight class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>
</template>
