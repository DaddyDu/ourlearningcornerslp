<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import logo from '../../../assets/icons/logo.png';
import { dashboard, home, login } from '@/routes';
import { index as freeResources } from '@/routes/free-resources';

defineProps<{
    onEnrollClick?: () => void;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const mobileMenuOpen = ref(false);

const navLinks = [
    { label: 'Workshops', href: '/#workshops' },
    { label: 'How It Works', href: '/#how-it-works' },
    { label: 'About Teacher Jacq', href: '/#about' },
    { label: 'Gallery', href: '/#workshop-gallery' },
    { label: 'FAQs', href: '/#faqs' },
    { label: 'Contact', href: '/#contact' },
];
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-[#E2ECF4] bg-white/95 backdrop-blur-md"
    >
        <div
            class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8"
        >
            <Link :href="home()" class="flex items-center">
                <img
                    :src="logo"
                    alt="Our Learning Corner — A Safe Space to Grow"
                    class="h-14 w-auto object-contain sm:h-16"
                />
            </Link>

            <nav
                aria-label="Primary navigation"
                class="hidden items-center gap-5 lg:flex"
            >
                <a
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="text-sm font-medium text-[#475569] transition hover:text-[#0EA5A4]"
                >
                    {{ item.label }}
                </a>
                <Link
                    :href="freeResources()"
                    class="text-sm font-semibold text-[#0EA5A4] transition hover:text-[#0B8382]"
                >
                    Free Resources
                </Link>
            </nav>

            <div class="hidden items-center gap-3 lg:flex">
                <Link
                    v-if="user"
                    :href="dashboard()"
                    class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:bg-[#E6F7F7]/50 hover:text-[#0EA5A4]"
                >
                    Parent Portal
                </Link>
                <Link
                    v-else
                    :href="login()"
                    class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:bg-[#E6F7F7]/50 hover:text-[#0EA5A4]"
                >
                    Parent Login
                </Link>

                <a
                    href="/#workshops"
                    class="rounded-full bg-[#E93578] px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                >
                    Enroll Now
                </a>
            </div>

            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl border border-[#DCE7F0] bg-white p-2 text-[#1A3668] lg:hidden"
                aria-label="Toggle navigation"
                @click="mobileMenuOpen = !mobileMenuOpen"
            >
                <X v-if="mobileMenuOpen" class="h-5 w-5" />
                <Menu v-else class="h-5 w-5" />
            </button>
        </div>

        <div
            v-if="mobileMenuOpen"
            class="border-t border-[#E2ECF4] bg-white px-4 py-4 lg:hidden"
        >
            <div class="flex flex-col gap-3">
                <a
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="rounded-lg px-2 py-1.5 text-sm font-medium text-[#475569] hover:bg-[#E6F7F7] hover:text-[#0EA5A4]"
                    @click="mobileMenuOpen = false"
                >
                    {{ item.label }}
                </a>
                <Link
                    :href="freeResources()"
                    class="rounded-lg px-2 py-1.5 text-sm font-semibold text-[#0EA5A4] hover:bg-[#E6F7F7]"
                    @click="mobileMenuOpen = false"
                >
                    Free Resources
                </Link>
                <div class="mt-2 flex flex-col gap-2 border-t border-[#E2ECF4] pt-3">
                    <Link
                        v-if="user"
                        :href="dashboard()"
                        class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-center text-sm font-semibold text-[#1A3668]"
                    >
                        Parent Portal
                    </Link>
                    <Link
                        v-else
                        :href="login()"
                        class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-center text-sm font-semibold text-[#1A3668]"
                    >
                        Parent Login
                    </Link>
                    <a
                        href="/#workshops"
                        class="rounded-full bg-[#E93578] px-4 py-2 text-center text-sm font-semibold text-white transition hover:bg-[#D42667]"
                        @click="mobileMenuOpen = false"
                    >
                        Enroll Now
                    </a>
                </div>
            </div>
        </div>
    </header>
</template>
