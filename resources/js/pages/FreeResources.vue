<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUp,
    Download,
    ExternalLink,
    FileText,
    Gift,
    Play,
    Stethoscope,
} from '@lucide/vue';
import { ref } from 'vue';
import Navbar from '@/components/public/Navbar.vue';
import VideoPlayerDialog from '@/components/VideoPlayerDialog.vue';
import { home, login } from '@/routes';

export interface PublicFreeResourceItem {
    id: number;
    type: 'free_seminar' | 'free_printable' | 'professional_support';
    title: string;
    description: string | null;
    button_label: string | null;
    external_url: string | null;
    stream_url: string | null;
    download_url: string | null;
}

defineProps<{
    seminars: PublicFreeResourceItem[];
    printables: PublicFreeResourceItem[];
    professionals: PublicFreeResourceItem[];
}>();

const playingSeminar = ref<PublicFreeResourceItem | null>(null);
</script>

<template>
    <Head title="Free Resources — Our Learning Corner" />

    <div id="top" class="min-h-screen scroll-smooth bg-[#F4F8FB] text-[#1A3668]">
        <Navbar />

        <main class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6 lg:px-8">
            <!-- Hero Banner -->
            <section class="rounded-3xl border border-[#DCE7F0] bg-gradient-to-br from-white via-[#F4F8FB] to-[#E6F7F7] p-7 shadow-sm sm:p-10">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]">
                        Open Access · No Login Required
                    </span>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-[#1A3668] sm:text-4xl">
                        Resources
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569] sm:text-base">
                        Helpful tools, learning opportunities, and trusted professional resources for your child’s development journey.
                    </p>
                </div>

                <!-- 3 Quick-Jump Category Cards -->
                <div class="mt-8 grid gap-4 md:grid-cols-3">
                    <a
                        href="#free-seminars"
                        class="group flex items-center justify-between gap-4 rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/80 p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#0EA5A4] text-white shadow-xs">
                                <Play class="h-5 w-5 fill-current" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-[#1A3668]">Free Seminars</h2>
                                <p class="text-xs text-[#475569]">
                                    {{ seminars.length }} introductory learning {{ seminars.length === 1 ? 'experience' : 'experiences' }}
                                </p>
                            </div>
                        </div>
                        <ArrowRight class="h-4 w-4 shrink-0 text-[#0EA5A4] transition group-hover:translate-x-0.5" />
                    </a>

                    <a
                        href="#free-printables"
                        class="group flex items-center justify-between gap-4 rounded-2xl border border-[#FBCFE8] bg-[#FDF2F7]/90 p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E93578] text-white shadow-xs">
                                <FileText class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-[#1A3668]">Free Printables</h2>
                                <p class="text-xs text-[#475569]">
                                    {{ printables.length }} practical {{ printables.length === 1 ? 'tool' : 'tools' }} for parents
                                </p>
                            </div>
                        </div>
                        <ArrowRight class="h-4 w-4 shrink-0 text-[#E93578] transition group-hover:translate-x-0.5" />
                    </a>

                    <a
                        href="#professional-support"
                        class="group flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50/80 p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white shadow-xs">
                                <Stethoscope class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-[#1A3668]">Find Professional Support</h2>
                                <p class="text-xs text-[#475569]">
                                    Directories &amp; resources from associations
                                </p>
                            </div>
                        </div>
                        <ArrowRight class="h-4 w-4 shrink-0 text-amber-600 transition group-hover:translate-x-0.5" />
                    </a>
                </div>
            </section>

            <!-- 01. FREE SEMINARS -->
            <section id="free-seminars" class="scroll-mt-24 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#E6F7F7] px-5 py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#0EA5A4] text-xs font-bold text-white">
                            01.
                        </span>
                        <h2 class="text-sm font-extrabold tracking-wider text-[#1A3668] uppercase">
                            Free Seminars
                        </h2>
                    </div>
                    <a href="#top" class="inline-flex items-center gap-1 text-xs font-semibold text-[#0EA5A4] hover:underline">
                        <span>Back to top</span>
                        <ArrowUp class="h-3.5 w-3.5" />
                    </a>
                </div>

                <p class="text-sm text-[#475569]">
                    Introductory learning experiences to help you get started.
                </p>

                <div v-if="seminars.length > 0" class="grid gap-6 md:grid-cols-2">
                    <article
                        v-for="seminar in seminars"
                        :key="seminar.id"
                        class="flex flex-col justify-between rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs transition hover:-translate-y-0.5 hover:border-[#0EA5A4]/50 hover:shadow-md"
                    >
                        <div>
                            <button
                                type="button"
                                class="group relative flex aspect-video w-full items-center justify-center overflow-hidden rounded-2xl bg-[#1A3668] text-left text-white shadow-inner"
                                @click="playingSeminar = seminar"
                            >
                                <video
                                    v-if="seminar.stream_url"
                                    :src="`${seminar.stream_url}#t=0.5`"
                                    preload="metadata"
                                    muted
                                    playsinline
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[#1A3668]/75 via-[#1A3668]/20 to-transparent transition group-hover:bg-[#1A3668]/35"
                                />
                                <span
                                    class="absolute inset-0 flex items-center justify-center"
                                >
                                    <span
                                        class="flex h-14 w-14 items-center justify-center rounded-full bg-white/95 text-[#1A3668] shadow-lg transition group-hover:scale-105"
                                    >
                                        <Play class="ml-0.5 h-6 w-6 fill-current" />
                                    </span>
                                </span>
                                <span class="absolute inset-x-4 bottom-3 truncate text-sm font-bold text-white drop-shadow-xs">
                                    {{ seminar.title }}
                                </span>
                            </button>

                            <h3 class="mt-4 text-lg font-bold text-[#1A3668]">
                                {{ seminar.title }}
                            </h3>
                            <p v-if="seminar.description" class="mt-1.5 text-sm leading-relaxed text-[#475569]">
                                {{ seminar.description }}
                            </p>
                        </div>

                        <div class="mt-5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full bg-[#0EA5A4] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#0B8382]"
                                @click="playingSeminar = seminar"
                            >
                                <span>Watch the Free Seminar</span>
                                <ArrowRight class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </article>
                </div>
                <div
                    v-else
                    class="rounded-3xl border border-dashed border-[#DCE7F0] bg-white p-8 text-center text-sm text-[#64748B]"
                >
                    No free seminars published yet. Check back soon!
                </div>

                <!-- Promo Strip -->
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#FBCFE8] bg-[#FDF2F7] px-6 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-[#E93578] shadow-2xs">
                            <Gift class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[#1A3668]">Want to learn more?</p>
                            <p class="text-xs text-[#475569]">
                                Explore our recorded seminars for more comprehensive guidance, practical strategies, and real-life examples for everyday parenting.
                            </p>
                        </div>
                    </div>
                    <Link
                        :href="`${home().url}#workshops`"
                        class="inline-flex items-center gap-2 rounded-full bg-[#E93578] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                    >
                        <span>Explore Recorded Seminars</span>
                        <ArrowRight class="h-3.5 w-3.5" />
                    </Link>
                </div>
            </section>

            <!-- 02. FREE PRINTABLES -->
            <section id="free-printables" class="scroll-mt-24 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#FDF2F7] px-5 py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#E93578] text-xs font-bold text-white">
                            02.
                        </span>
                        <h2 class="text-sm font-extrabold tracking-wider text-[#1A3668] uppercase">
                            Free Printables
                        </h2>
                    </div>
                    <a href="#top" class="inline-flex items-center gap-1 text-xs font-semibold text-[#E93578] hover:underline">
                        <span>Back to top</span>
                        <ArrowUp class="h-3.5 w-3.5" />
                    </a>
                </div>

                <p class="text-sm text-[#475569]">
                    Practical tools to support your child’s development and everyday routines.
                </p>

                <div v-if="printables.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="printable in printables"
                        :key="printable.id"
                        class="flex flex-col justify-between rounded-3xl border border-[#DCE7F0] bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-[#0EA5A4]/50 hover:shadow-md"
                    >
                        <div>
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#FDF2F7] text-[#E93578]">
                                <FileText class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-[#1A3668]">
                                {{ printable.title }}
                            </h3>
                            <p v-if="printable.description" class="mt-1.5 text-xs leading-relaxed text-[#475569]">
                                {{ printable.description }}
                            </p>
                        </div>

                        <div class="mt-5">
                            <a
                                v-if="printable.download_url"
                                :href="printable.download_url"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#0EA5A4] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#0B8382]"
                            >
                                <Download class="h-3.5 w-3.5" />
                                <span>Download Resource</span>
                            </a>
                        </div>
                    </article>
                </div>
                <div
                    v-else
                    class="rounded-3xl border border-dashed border-[#DCE7F0] bg-white p-8 text-center text-sm text-[#64748B]"
                >
                    No free printables published yet. Check back soon!
                </div>
            </section>

            <!-- 03. FIND PROFESSIONAL SUPPORT -->
            <section id="professional-support" class="scroll-mt-24 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-amber-50 px-5 py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">
                            03.
                        </span>
                        <h2 class="text-sm font-extrabold tracking-wider text-[#1A3668] uppercase">
                            Find Professional Support
                        </h2>
                    </div>
                    <a href="#top" class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:underline">
                        <span>Back to top</span>
                        <ArrowUp class="h-3.5 w-3.5" />
                    </a>
                </div>

                <p class="text-sm text-[#475569]">
                    Looking for professional services for your child? These resources from national professional associations can help you find practitioners and check professional credentials.
                </p>

                <div v-if="professionals.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="item in professionals"
                        :key="item.id"
                        class="flex flex-col justify-between rounded-3xl border border-[#DCE7F0] bg-white p-5 text-center shadow-xs transition hover:-translate-y-0.5 hover:border-[#0EA5A4]/50 hover:shadow-md"
                    >
                        <div class="flex flex-col items-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E6F7F7] text-[#0EA5A4]">
                                <Stethoscope class="h-6 w-6" />
                            </span>
                            <h3 class="mt-4 text-base font-bold text-[#1A3668]">
                                {{ item.title }}
                            </h3>
                            <p v-if="item.description" class="mt-1.5 text-xs leading-relaxed text-[#475569]">
                                {{ item.description }}
                            </p>
                        </div>

                        <div class="mt-5">
                            <a
                                v-if="item.external_url"
                                :href="item.external_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                            >
                                <span>{{ item.button_label || 'View Directory' }}</span>
                                <ExternalLink class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </article>
                </div>
                <div
                    v-else
                    class="rounded-3xl border border-dashed border-[#DCE7F0] bg-white p-8 text-center text-sm text-[#64748B]"
                >
                    No professional directories published yet. Check back soon!
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="mt-12 border-t border-[#E2ECF4] bg-white py-10 text-sm text-[#475569]">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
                <div>
                    <p class="font-semibold text-[#1A3668]">
                        Our Learning Corner — “A Safe Space to Grow”
                    </p>
                    <p class="mt-1 text-xs text-[#64748B]">
                        © {{ new Date().getFullYear() }} Our Learning Corner SLP. All rights reserved.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-5 text-xs font-medium">
                    <Link :href="home()" class="hover:text-[#0EA5A4]">Home</Link>
                    <a href="/#workshops" class="hover:text-[#0EA5A4]">Workshops</a>
                    <a href="/#about" class="hover:text-[#0EA5A4]">About Teacher Jacq</a>
                    <a href="/#faqs" class="hover:text-[#0EA5A4]">FAQs</a>
                    <Link :href="login()" class="font-semibold text-[#0EA5A4] hover:underline">
                        Parent Login
                    </Link>
                </div>
            </div>
        </footer>

        <VideoPlayerDialog
            :open="playingSeminar !== null"
            :title="playingSeminar?.title ?? 'Free Seminar'"
            :src="playingSeminar?.stream_url ?? null"
            :download-url="playingSeminar?.download_url ?? null"
            @update:open="(open) => !open && (playingSeminar = null)"
        />
    </div>
</template>
