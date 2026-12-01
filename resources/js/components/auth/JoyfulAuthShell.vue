<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Sparkles } from '@lucide/vue';
import logo from '../../../assets/icons/logo.png';
import { home } from '@/routes';

defineProps<{
    mode: 'login' | 'register';
    panelTitle: string;
    panelSubtitle: string;
    panelCtaLabel: string;
    panelCtaHref: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#FDFBF7] px-4 py-10 text-[#1F2D2B] sm:px-6 lg:px-8"
    >
        <!-- Joyful pastel background accents matching the logo palette -->
        <div
            class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-[#49C5B6]/20 blur-3xl"
        />
        <div
            class="pointer-events-none absolute top-1/3 -right-24 h-96 w-96 rounded-full bg-[#F7B84B]/20 blur-3xl"
        />
        <div
            class="pointer-events-none absolute -bottom-24 left-1/3 h-80 w-80 rounded-full bg-[#F2849E]/20 blur-3xl"
        />

        <div class="relative z-10 w-full max-w-5xl">
            <div class="mb-5 flex items-center justify-between">
                <Link
                    :href="home()"
                    class="inline-flex items-center gap-2 rounded-full border border-[#E8E2D6] bg-white/90 px-4 py-2 text-xs font-semibold text-[#2F6F65] shadow-xs transition hover:bg-[#E7F1EE]"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Back to Home</span>
                </Link>
            </div>

            <div
                class="grid overflow-hidden rounded-[2rem] border border-[#E8E2D6] bg-white shadow-xl lg:grid-cols-12"
            >
                <!-- Form Panel -->
                <div class="p-7 sm:p-10 lg:col-span-7 lg:p-12">
                    <div class="mb-6 flex items-center gap-3">
                        <img
                            :src="logo"
                            alt="Our Learning Corner"
                            class="h-12 w-auto object-contain"
                        />
                    </div>

                    <slot />
                </div>

                <!-- Joyful Brand / Pattern Panel -->
                <div
                    class="relative flex flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#2F6F65] via-[#2A8C82] to-[#49C5B6] p-8 text-center text-white sm:p-10 lg:col-span-5"
                >
                    <!-- Organic wave & bubble SVG pattern -->
                    <svg
                        class="pointer-events-none absolute inset-0 h-full w-full opacity-25"
                        viewBox="0 0 400 600"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,120 C120,180 260,60 400,140 L400,0 L0,0 Z"
                            fill="#F7B84B"
                        />
                        <path
                            d="M0,480 C140,420 260,540 400,450 L400,600 L0,600 Z"
                            fill="#F2849E"
                        />
                        <circle cx="320" cy="240" r="65" fill="#FDFBF7" fill-opacity="0.35" />
                        <circle cx="75" cy="360" r="45" fill="#F7B84B" fill-opacity="0.4" />
                    </svg>

                    <div class="relative z-10 flex flex-col items-center">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3.5 py-1 text-xs font-semibold tracking-wider text-white uppercase backdrop-blur-xs"
                        >
                            <Sparkles class="h-3.5 w-3.5 text-[#FFE08A]" />
                            A Safe Space to Grow
                        </span>

                        <h2 class="mt-5 text-3xl font-extrabold tracking-tight text-white">
                            {{ panelTitle }}
                        </h2>

                        <p class="mt-3 max-w-xs text-sm leading-relaxed text-white/90">
                            {{ panelSubtitle }}
                        </p>

                        <Link
                            :href="panelCtaHref"
                            class="mt-7 inline-flex items-center justify-center rounded-full border-2 border-white bg-white/15 px-8 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white hover:text-[#2F6F65]"
                        >
                            {{ panelCtaLabel }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
