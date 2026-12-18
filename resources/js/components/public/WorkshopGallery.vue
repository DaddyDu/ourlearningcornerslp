<script setup lang="ts">
import { ChevronLeft, ChevronRight, Images, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const modules = import.meta.glob<string>('../../../assets/gallery/*.{png,jpg,jpeg,webp}', {
    eager: true,
    import: 'default',
});

const images = Object.entries(modules)
    .sort(([a], [b]) => a.localeCompare(b, undefined, { numeric: true }))
    .map(([path, src], index) => ({
        id: index + 1,
        src,
        alt: `Our Learning Corner workshop moment ${index + 1}`,
        filename: path.split('/').pop() ?? `workshop-${index + 1}`,
    }));

const showAll = ref(false);
const lightboxIndex = ref<number | null>(null);

const visibleImages = computed(() =>
    showAll.value ? images : images.slice(0, 8),
);

function openLightbox(index: number): void {
    lightboxIndex.value = index;
}

function closeLightbox(): void {
    lightboxIndex.value = null;
}

function nextImage(): void {
    if (lightboxIndex.value === null) {
        return;
    }

    lightboxIndex.value = (lightboxIndex.value + 1) % images.length;
}

function prevImage(): void {
    if (lightboxIndex.value === null) {
        return;
    }

    lightboxIndex.value = (lightboxIndex.value - 1 + images.length) % images.length;
}

function onKeydown(event: KeyboardEvent): void {
    if (lightboxIndex.value === null) {
        return;
    }

    if (event.key === 'Escape') {
        closeLightbox();
    } else if (event.key === 'ArrowRight') {
        nextImage();
    } else if (event.key === 'ArrowLeft') {
        prevImage();
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <section
        id="workshop-gallery"
        class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8"
    >
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                    <Images class="h-3.5 w-3.5" />
                    Workshop Moments &amp; Community
                </p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1A3668]">
                    Workshop Gallery
                </h2>
                <p class="mt-2 max-w-2xl text-sm text-[#475569]">
                    A glimpse into our learning sessions, shared conversations, and meaningful moments with Filipino families.
                </p>
            </div>

            <button
                v-if="images.length > 8"
                type="button"
                class="self-start rounded-full border border-[#DCE7F0] bg-white px-5 py-2 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:bg-[#E6F7F7]/50 hover:text-[#0EA5A4] sm:self-auto"
                @click="showAll = !showAll"
            >
                {{ showAll ? 'Show Fewer Photos' : `View All ${images.length} Photos` }}
            </button>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            <button
                v-for="(image, index) in visibleImages"
                :key="image.id"
                type="button"
                class="group relative aspect-[4/3] overflow-hidden rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] shadow-xs focus:ring-2 focus:ring-[#0EA5A4] focus:outline-none"
                @click="openLightbox(index)"
            >
                <img
                    :src="image.src"
                    :alt="image.alt"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                    loading="lazy"
                />
                <span
                    class="absolute inset-0 bg-[#1A3668]/0 transition group-hover:bg-[#1A3668]/15"
                />
            </button>
        </div>

        <Teleport to="body">
            <div
                v-if="lightboxIndex !== null && images[lightboxIndex]"
                class="fixed inset-0 z-50 flex items-center justify-center bg-[#1A3668]/90 p-4 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
                @click.self="closeLightbox"
            >
                <button
                    type="button"
                    class="absolute top-5 right-5 rounded-full bg-white/15 p-2.5 text-white transition hover:bg-white/25"
                    aria-label="Close gallery lightbox"
                    @click="closeLightbox"
                >
                    <X class="h-5 w-5" />
                </button>

                <button
                    type="button"
                    class="absolute top-1/2 left-4 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white transition hover:bg-white/25"
                    aria-label="Previous photo"
                    @click="prevImage"
                >
                    <ChevronLeft class="h-6 w-6" />
                </button>

                <div class="max-h-[85vh] max-w-5xl overflow-hidden rounded-2xl bg-black/40 shadow-2xl">
                    <img
                        :src="images[lightboxIndex].src"
                        :alt="images[lightboxIndex].alt"
                        class="max-h-[80vh] w-auto max-w-full object-contain"
                    />
                    <div class="bg-[#1A3668] px-4 py-2.5 text-center text-xs font-medium text-white">
                        Photo {{ lightboxIndex + 1 }} of {{ images.length }}
                    </div>
                </div>

                <button
                    type="button"
                    class="absolute top-1/2 right-4 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white transition hover:bg-white/25"
                    aria-label="Next photo"
                    @click="nextImage"
                >
                    <ChevronRight class="h-6 w-6" />
                </button>
            </div>
        </Teleport>
    </section>
</template>
