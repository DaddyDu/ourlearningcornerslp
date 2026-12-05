<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarClock, PlayCircle, Users } from '@lucide/vue';
import { show as checkoutShow } from '@/routes/checkout';
import type { PublicWorkshop } from '@/types/workshop';

defineProps<{
    workshop: PublicWorkshop;
}>();

defineEmits<{
    enroll: [workshop: PublicWorkshop];
}>();

function formatPeso(amount: number): string {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);
}
</script>

<template>
    <article
        class="group flex h-full flex-col justify-between rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0EA5A4]/50 hover:shadow-md"
    >
        <div>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <span
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    {{ workshop.category }}
                </span>

                <span
                    v-if="workshop.remaining_slots !== null"
                    class="inline-flex items-center gap-1 rounded-full bg-[#FDF2F7] px-3 py-1 text-xs font-semibold text-[#E93578]"
                >
                    <Users class="h-3.5 w-3.5" />
                    {{ workshop.remaining_slots }} slots left
                </span>
            </div>

            <h3 class="text-xl font-bold tracking-tight text-[#1A3668] transition group-hover:text-[#0EA5A4]">
                {{ workshop.title }}
            </h3>
            <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                {{ workshop.subtitle }}
            </p>

            <div class="mt-5 space-y-2.5 rounded-2xl bg-[#F4F8FB] p-3.5 text-xs text-[#475569]">
                <div v-if="workshop.next_session_label" class="flex items-center gap-2 font-medium text-[#1A3668]">
                    <CalendarClock class="h-4 w-4 shrink-0 text-[#E93578]" />
                    <span>Next live: {{ workshop.next_session_label }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <PlayCircle class="h-4 w-4 shrink-0 text-[#0EA5A4]" />
                    <span>{{ workshop.recording_access_days }}-day replay access + permanent PDF handouts</span>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-between gap-3 border-t border-[#E2ECF4] pt-5">
            <div>
                <p class="text-[11px] font-semibold tracking-wide text-[#64748B] uppercase">
                    {{ (workshop.variants?.length ?? 0) > 1 ? 'Starting At' : 'Program Fee' }}
                </p>
                <p class="text-2xl font-extrabold tracking-tight text-[#1A3668]">
                    {{ formatPeso(workshop.price) }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Link
                    :href="checkoutShow(workshop.slug)"
                    class="rounded-full border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                >
                    Details
                </Link>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                    @click="$emit('enroll', workshop)"
                >
                    <span>Enroll</span>
                    <ArrowRight class="h-4 w-4" />
                </button>
            </div>
        </div>
    </article>
</template>
