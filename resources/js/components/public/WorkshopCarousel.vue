<script setup lang="ts">
import { ChevronLeft, ChevronRight, Sparkles } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import carousel1 from '../../../assets/carousel/carousel-1-scaled.png';
import carousel2 from '../../../assets/carousel/carousel-2-scaled.png';
import carousel3 from '../../../assets/carousel/carousel-3-scaled.png';
import carousel8 from '../../../assets/carousel/carousel-8-scaled.png';
import carousel16 from '../../../assets/carousel/carousel-16-scaled.png';

interface CarouselSlide {
    src: string;
    alt: string;
    badge: string;
    caption: string;
}

const slides: CarouselSlide[] = [
    {
        src: carousel1,
        alt: 'Teacher Jacq facilitating a warm, play-based speech and language workshop for families',
        badge: 'Meet Teacher Jacq',
        caption: 'Warm, connection-first guidance led by PRC-licensed Filipino SLP Teacher Jacq.',
    },
    {
        src: carousel2,
        alt: 'Parents and caregivers learning practical home communication strategies',
        badge: 'Parent Coaching',
        caption: 'Practical home routines in English and Taglish that fit everyday family life.',
    },
    {
        src: carousel3,
        alt: 'Small-group workshop cohort matched by communication profile',
        badge: 'Small-Group Cohorts',
        caption: 'Thoughtfully matched small groups so every session speaks to where your child is now.',
    },
    {
        src: carousel8,
        alt: 'Interactive play-based communication activities at Our Learning Corner',
        badge: 'Play-Based Strategies',
        caption: 'Neurodiversity-affirming activities that invite communication without pressure.',
    },
    {
        src: carousel16,
        alt: 'Our Learning Corner workshop community and family support',
        badge: 'A Safe Space to Grow',
        caption: 'Supportive Filipino families growing together with live sessions, replays, and handouts.',
    },
];

const currentIndex = ref(0);
const isPaused = ref(false);
let timer: ReturnType<typeof setInterval> | null = null;

function next(): void {
    currentIndex.value = (currentIndex.value + 1) % slides.length;
}

function prev(): void {
    currentIndex.value = (currentIndex.value - 1 + slides.length) % slides.length;
}

function goTo(index: number): void {
    currentIndex.value = index;
}

onMounted(() => {
    timer = setInterval(() => {
        if (!isPaused.value) {
            next();
        }
    }, 5500);
});

onBeforeUnmount(() => {
    if (timer !== null) {
        clearInterval(timer);
    }
});
</script>

<template>
    <section
        id="gallery"
        class="mx-auto max-w-6xl px-4 pt-8 pb-6 sm:px-6 sm:pt-10 lg:px-8"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
    >
        <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <p class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                    <Sparkles class="h-3.5 w-3.5" />
                    Inside Our Learning Corner
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1F2D2B] sm:text-3xl">
                    Workshops &amp; Moments with Teacher Jacq
                </h2>
            </div>
            <p class="max-w-md text-sm text-[#52635E]">
                A closer look at our play-based parent workshops, small-group sessions, and community.
            </p>
        </div>

        <div
            class="relative overflow-hidden rounded-[2rem] border border-[#E8E2D6] bg-white shadow-md"
        >
            <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#F7F3EA] sm:aspect-[21/9]">
                <div
                    class="flex h-full transition-transform duration-500 ease-out"
                    :style="{ transform: `translateX(-${currentIndex * 100}%)` }"
                >
                    <div
                        v-for="(slide, index) in slides"
                        :key="index"
                        class="relative h-full w-full shrink-0"
                    >
                        <img
                            :src="slide.src"
                            :alt="slide.alt"
                            class="h-full w-full object-cover object-center"
                            loading="lazy"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-[#1F2D2B]/80 via-[#1F2D2B]/20 to-transparent"
                        />
                        <div class="absolute inset-x-0 bottom-0 p-5 text-white sm:p-8">
                            <span
                                class="inline-flex items-center rounded-full bg-[#2F6F65]/90 px-3 py-1 text-xs font-semibold tracking-wide text-white backdrop-blur-xs"
                            >
                                {{ slide.badge }}
                            </span>
                            <p class="mt-2.5 max-w-2xl text-sm font-medium text-[#FDFBF7] sm:text-lg">
                                {{ slide.caption }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Prev / Next Buttons -->
                <button
                    type="button"
                    class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full border border-white/30 bg-[#1F2D2B]/55 p-2.5 text-white backdrop-blur-xs transition hover:bg-[#1F2D2B]/80 sm:left-5"
                    aria-label="Previous slide"
                    @click="prev"
                >
                    <ChevronLeft class="h-5 w-5" />
                </button>
                <button
                    type="button"
                    class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full border border-white/30 bg-[#1F2D2B]/55 p-2.5 text-white backdrop-blur-xs transition hover:bg-[#1F2D2B]/80 sm:right-5"
                    aria-label="Next slide"
                    @click="next"
                >
                    <ChevronRight class="h-5 w-5" />
                </button>
            </div>

            <!-- Dot & Thumbnail Indicators -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#F0EBE1] bg-white px-5 py-3.5 sm:px-8">
                <div class="flex items-center gap-2">
                    <button
                        v-for="(slide, index) in slides"
                        :key="index"
                        type="button"
                        class="h-2.5 rounded-full transition-all"
                        :class="
                            currentIndex === index
                                ? 'w-8 bg-[#D96B43]'
                                : 'w-2.5 bg-[#D8D1C5] hover:bg-[#2F6F65]/60'
                        "
                        :aria-label="`Go to slide ${index + 1}: ${slide.badge}`"
                        :aria-current="currentIndex === index ? 'true' : 'false'"
                        @click="goTo(index)"
                    />
                </div>

                <span class="text-xs font-medium text-[#5A6D68]">
                    {{ currentIndex + 1 }} / {{ slides.length }}
                </span>
            </div>
        </div>
    </section>
</template>
