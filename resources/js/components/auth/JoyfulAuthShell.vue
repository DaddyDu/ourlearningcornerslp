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
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#F4F8FB] px-4 py-10 text-[#1A3668] sm:px-6 lg:px-8"
    >
        <!-- Soft brand background accents -->
        <div
            class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-[#0EA5A4]/15 blur-3xl"
        />
        <div
            class="pointer-events-none absolute top-1/3 -right-24 h-96 w-96 rounded-full bg-[#E93578]/10 blur-3xl"
        />
        <div
            class="pointer-events-none absolute -bottom-24 left-1/3 h-80 w-80 rounded-full bg-[#0EA5A4]/15 blur-3xl"
        />

        <div class="relative z-10 w-full max-w-5xl">
            <div class="mb-5 flex items-center justify-between">
                <Link
                    :href="home()"
                    class="inline-flex items-center gap-2 rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] shadow-xs transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Back to Home</span>
                </Link>
            </div>

            <div
                class="grid overflow-hidden rounded-[2rem] border border-[#DCE7F0] bg-white shadow-xl lg:grid-cols-12"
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

                <!-- Brand / Pattern Panel -->
                <div
                    class="relative flex flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#1A3668] via-[#1E477A] to-[#0EA5A4] p-8 text-center text-white sm:p-10 lg:col-span-5"
                >
                    <!-- Organic wave & bubble SVG pattern -->
                    <svg
                        class="pointer-events-none absolute inset-0 h-full w-full opacity-20"
                        viewBox="0 0 400 600"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,120 C120,180 260,60 400,140 L400,0 L0,0 Z"
                            fill="#0EA5A4"
                        />
                        <path
                            d="M0,480 C140,420 260,540 400,450 L400,600 L0,600 Z"
                            fill="#E93578"
                        />
                        <circle cx="320" cy="240" r="65" fill="#FFFFFF" fill-opacity="0.3" />
                        <circle cx="75" cy="360" r="45" fill="#E93578" fill-opacity="0.35" />
                    </svg>

                    <div class="relative z-10 flex flex-col items-center">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold tracking-wider text-white uppercase backdrop-blur-xs"
                        >
                            <Sparkles class="h-3.5 w-3.5 text-[#FDE047]" />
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
                            class="mt-7 inline-flex items-center justify-center rounded-full border-2 border-white bg-white/15 px-8 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white hover:text-[#1A3668]"
                        >
                            {{ panelCtaLabel }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
