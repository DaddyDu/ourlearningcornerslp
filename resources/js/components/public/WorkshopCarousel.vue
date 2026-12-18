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
        alt: 'Guided by a real licensed SLP',
        badge: 'Guided by a real licensed SLP',
        caption: 'Professional knowledge, clinical experience, and a human perspective from a Filipino licensed speech-language pathologist.',
    },
    {
        src: carousel2,
        alt: 'Learning and Support for Families',
        badge: 'Learning and Support for Families',
        caption: 'Self-paced recorded seminars and interactive online workshops with practical guidance you can bring into everyday family life.',
    },
    {
        src: carousel3,
        alt: 'Understanding Beyond Speech Therapy Activities',
        badge: 'Understanding Beyond Speech Therapy Activities',
        caption: 'More than activities, materials and techniques. Understand the principles, clinical reasoning, and developmental needs behind the strategies.',
    },
    {
        src: carousel8,
        alt: 'Honoring Neurodiversity',
        badge: 'Honoring Neurodiversity',
        caption: 'Respecting each child’s different ways of communicating, learning, developing, and experiencing the world, beyond typical expectations and milestones.',
    },
    {
        src: carousel16,
        alt: 'Human Needs Before Expectations',
        badge: 'Human Needs Before Expectations',
        caption: 'Prioritizing the human needs of children and families, fostering growth and understanding beyond conventional expectations.',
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
                <p class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                    <Sparkles class="h-3.5 w-3.5" />
                    Welcome to Our Learning Corner
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1A3668] sm:text-3xl">
                    A Safe Space to Grow
                </h2>
            </div>
            <p class="max-w-md text-sm text-[#475569]">
                Practical, neurodiverse-friendly workshops for Filipino families navigating children's communication, development, and unique needs.
            </p>
        </div>

        <div
            class="relative overflow-hidden rounded-[2rem] border border-[#DCE7F0] bg-white shadow-md"
        >
            <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#F4F8FB] sm:aspect-[21/9]">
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
                            class="absolute inset-0 bg-gradient-to-t from-[#1A3668]/85 via-[#1A3668]/25 to-transparent"
                        />
                        <div class="absolute inset-x-0 bottom-0 p-5 text-white sm:p-8">
                            <span
                                class="inline-flex items-center rounded-full bg-[#0EA5A4]/90 px-3 py-1 text-xs font-semibold tracking-wide text-white backdrop-blur-xs"
                            >
                                {{ slide.badge }}
                            </span>
                            <p class="mt-2.5 max-w-2xl text-sm font-medium text-white sm:text-lg">
                                {{ slide.caption }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Prev / Next Buttons -->
                <button
                    type="button"
                    class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full border border-white/30 bg-[#1A3668]/55 p-2.5 text-white backdrop-blur-xs transition hover:bg-[#1A3668]/80 sm:left-5"
                    aria-label="Previous slide"
                    @click="prev"
                >
                    <ChevronLeft class="h-5 w-5" />
                </button>
                <button
                    type="button"
                    class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full border border-white/30 bg-[#1A3668]/55 p-2.5 text-white backdrop-blur-xs transition hover:bg-[#1A3668]/80 sm:right-5"
                    aria-label="Next slide"
                    @click="next"
                >
                    <ChevronRight class="h-5 w-5" />
                </button>
            </div>

            <!-- Dot & Thumbnail Indicators -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#E2ECF4] bg-white px-5 py-3.5 sm:px-8">
                <div class="flex items-center gap-2">
                    <button
                        v-for="(slide, index) in slides"
                        :key="index"
                        type="button"
                        class="h-2.5 rounded-full transition-all"
                        :class="
                            currentIndex === index
                                ? 'w-8 bg-[#E93578]'
                                : 'w-2.5 bg-[#CBD5E1] hover:bg-[#0EA5A4]/60'
                        "
                        :aria-label="`Go to slide ${index + 1}: ${slide.badge}`"
                        :aria-current="currentIndex === index ? 'true' : 'false'"
                        @click="goTo(index)"
                    />
                </div>

                <span class="text-xs font-medium text-[#64748B]">
                    {{ currentIndex + 1 }} / {{ slides.length }}
                </span>
            </div>
        </div>
    </section>
</template>
