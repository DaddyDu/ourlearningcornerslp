<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import logo from '../../../assets/icons/logo.png';
import { dashboard, home, login } from '@/routes';

defineProps<{
    onEnrollClick?: () => void;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const mobileMenuOpen = ref(false);

const navLinks = [
    { label: 'Workshops', href: '#workshops' },
    { label: 'How It Works', href: '#how-it-works' },
    { label: 'About Teacher Jacq', href: '#about' },
    { label: 'Gallery', href: '#workshop-gallery' },
    { label: 'FAQs', href: '#faqs' },
    { label: 'Contact', href: '#contact' },
];
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-[#E8E2D6] bg-[#FDFBF7]/95 backdrop-blur-md"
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
                class="hidden items-center gap-6 lg:flex"
            >
                <a
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="text-sm font-medium text-[#465753] transition hover:text-[#2F6F65]"
                >
                    {{ item.label }}
                </a>
            </nav>

            <div class="hidden items-center gap-3 lg:flex">
                <Link
                    v-if="user"
                    :href="dashboard()"
                    class="rounded-full border border-[#C9D8D3] bg-white px-4 py-2 text-sm font-medium text-[#2F6F65] transition hover:bg-[#E7F1EE]"
                >
                    Parent Portal
                </Link>
                <Link
                    v-else
                    :href="login()"
                    class="rounded-full border border-[#D8D1C5] bg-white px-4 py-2 text-sm font-medium text-[#1F2D2B] transition hover:border-[#2F6F65] hover:text-[#2F6F65]"
                >
                    Parent Login
                </Link>

                <a
                    href="#workshops"
                    class="rounded-full bg-[#D96B43] px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#C35A34]"
                >
                    Enroll Now
                </a>
            </div>

            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl border border-[#E2DBD0] bg-white p-2 text-[#1F2D2B] lg:hidden"
                aria-label="Toggle navigation"
                @click="mobileMenuOpen = !mobileMenuOpen"
            >
                <X v-if="mobileMenuOpen" class="h-5 w-5" />
                <Menu v-else class="h-5 w-5" />
            </button>
        </div>

        <div
            v-if="mobileMenuOpen"
            class="border-t border-[#E8E2D6] bg-[#FDFBF7] px-4 py-4 lg:hidden"
        >
            <div class="flex flex-col gap-3">
                <a
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="rounded-lg px-2 py-1.5 text-sm font-medium text-[#465753] hover:bg-[#E7F1EE] hover:text-[#2F6F65]"
                    @click="mobileMenuOpen = false"
                >
                    {{ item.label }}
                </a>
                <div class="mt-2 flex flex-col gap-2 border-t border-[#E8E2D6] pt-3">
                    <Link
                        v-if="user"
                        :href="dashboard()"
                        class="rounded-full border border-[#C9D8D3] bg-white px-4 py-2 text-center text-sm font-medium text-[#2F6F65]"
                    >
                        Parent Portal
                    </Link>
                    <Link
                        v-else
                        :href="login()"
                        class="rounded-full border border-[#D8D1C5] bg-white px-4 py-2 text-center text-sm font-medium text-[#1F2D2B]"
                    >
                        Parent Login
                    </Link>
                    <a
                        href="#workshops"
                        class="rounded-full bg-[#D96B43] px-4 py-2 text-center text-sm font-semibold text-white"
                        @click="mobileMenuOpen = false"
                    >
                        Enroll Now
                    </a>
                </div>
            </div>
        </div>
    </header>
</template>
