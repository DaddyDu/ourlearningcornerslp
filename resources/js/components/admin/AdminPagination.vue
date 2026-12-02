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
        class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E2ECF4] px-5 py-3.5 text-xs text-[#475569]"
    >
        <p>
            Showing
            <span class="font-semibold text-[#1A3668]">{{ from ?? 0 }}</span>
            to
            <span class="font-semibold text-[#1A3668]">{{ to ?? 0 }}</span>
            of
            <span class="font-semibold text-[#1A3668]">{{ total.toLocaleString() }}</span>
            {{ itemLabel ?? 'records' }}
        </p>

        <div v-if="lastPage > 1" class="flex items-center gap-1.5">
            <button
                type="button"
                :disabled="currentPage <= 1"
                class="inline-flex h-8 items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                @click="emit('change', currentPage - 1)"
            >
                <ChevronLeft class="h-3.5 w-3.5" />
                <span>Prev</span>
            </button>

            <span class="px-2 font-medium text-[#1A3668]">
                Page {{ currentPage }} of {{ lastPage }}
            </span>

            <button
                type="button"
                :disabled="currentPage >= lastPage"
                class="inline-flex h-8 items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                @click="emit('change', currentPage + 1)"
            >
                <span>Next</span>
                <ChevronRight class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>
</template>
