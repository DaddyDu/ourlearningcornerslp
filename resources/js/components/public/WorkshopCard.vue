<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarClock, PlayCircle, Sparkles, Users } from '@lucide/vue';
import { computed } from 'vue';
import { show as checkoutShow } from '@/routes/checkout';
import type { PublicWorkshop } from '@/types/workshop';

const props = defineProps<{
    workshop: PublicWorkshop;
}>();

defineEmits<{
    enroll: [workshop: PublicWorkshop];
}>();

const discountHighlight = computed(() => {
    const discounted = (props.workshop.variants ?? []).filter(
        (v) => v.discounted_price !== null && v.discounted_price < v.price,
    );

    if (discounted.length === 0) {
        return null;
    }

    const lowest = discounted.reduce((best, current) => {
        const bestEff = best.discounted_price ?? best.price;
        const currEff = current.discounted_price ?? current.price;

        return currEff < bestEff ? current : best;
    });

    const original = lowest.price;
    const sale = lowest.discounted_price ?? lowest.price;
    const maxPercent = Math.max(
        ...discounted.map((v) => Math.round(((v.price - (v.discounted_price ?? v.price)) / v.price) * 100)),
    );

    return {
        original,
        sale,
        percent: maxPercent,
        savings: original - sale,
    };
});

const cardToneClass = computed(() => {
    if (props.workshop.category === 'Live Online Parent Workshop') {
        return discountHighlight.value
            ? 'bg-[#34b5cc]/12 border-[#34b5cc]/50 hover:border-[#34b5cc]'
            : 'bg-[#34b5cc]/12 border-[#34b5cc]/40 hover:border-[#34b5cc]';
    }

    if (props.workshop.category === 'Recorded Seminars Bundle') {
        return discountHighlight.value
            ? 'bg-[#ffefdd]/70 border-[#f2cfa8] hover:border-[#e6b885]'
            : 'bg-[#ffefdd]/70 border-[#f5d7b5] hover:border-[#e6b885]';
    }

    return discountHighlight.value
        ? 'bg-white border-[#FBCFE8] hover:border-[#E93578]/60'
        : 'bg-white border-[#DCE7F0] hover:border-[#0EA5A4]/50';
});

const innerBoxClass = computed(() =>
    props.workshop.category === 'Live Online Parent Workshop' ||
    props.workshop.category === 'Recorded Seminars Bundle'
        ? 'bg-white/80'
        : 'bg-[#F4F8FB]',
);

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
        class="group flex h-full flex-col justify-between overflow-hidden rounded-3xl border p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
        :class="cardToneClass"
    >
        <div>
            <!-- Discount Promo Banner -->
            <div
                v-if="discountHighlight"
                class="-mx-6 -mt-6 mb-5 flex items-center justify-between gap-2 bg-gradient-to-r from-[#E93578] to-[#F43F5E] px-5 py-2 text-xs font-bold text-white"
            >
                <span class="inline-flex items-center gap-1.5">
                    <Sparkles class="h-3.5 w-3.5" />
                    <span>Special Offer · Save {{ discountHighlight.percent }}%</span>
                </span>
                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-semibold">
                    {{ formatPeso(discountHighlight.savings) }} OFF
                </span>
            </div>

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

            <div class="mt-5 space-y-2.5 rounded-2xl p-3.5 text-xs text-[#475569]" :class="innerBoxClass">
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
                <div v-if="discountHighlight" class="flex items-baseline gap-2">
                    <p class="text-2xl font-extrabold tracking-tight text-[#E93578]">
                        {{ formatPeso(workshop.price) }}
                    </p>
                    <span class="text-xs font-semibold text-[#94A3B8] line-through">
                        {{ formatPeso(discountHighlight.original) }}
                    </span>
                </div>
                <p v-else class="text-2xl font-extrabold tracking-tight text-[#1A3668]">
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
