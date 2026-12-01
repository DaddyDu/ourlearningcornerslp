<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, ChevronDown, ChevronRight, Menu, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import logo from '../../assets/icons/logo.png';
import JoyfulBrandMotto from '@/components/JoyfulBrandMotto.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { getInitials } from '@/composables/useInitials';
import { home } from '@/routes';

export interface PortalBreadcrumb {
    label: string;
    href?: string;
}

defineProps<{
    breadcrumbs?: PortalBreadcrumb[];
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const mobileDrawerOpen = ref(false);
</script>

<template>
    <div class="flex h-screen w-full overflow-hidden bg-[#F4F8FB] text-[#1A3668]">
        <!-- Sticky Left Sidebar (Desktop) -->
        <aside
            class="hidden h-screen w-64 shrink-0 flex-col justify-between overflow-y-auto border-r border-[#E2ECF4] bg-white px-4 py-6 lg:flex"
        >
            <div>
                <Link :href="home()" class="flex flex-col items-start px-2">
                    <img
                        :src="logo"
                        alt="Our Learning Corner"
                        class="h-12 w-auto object-contain"
                    />
                    <span class="mt-1 font-serif text-xs italic text-[#0EA5A4]">
                        With Teacher Jacq
                    </span>
                </Link>

                <div class="mt-7">
                    <slot name="sidebar" />
                </div>
            </div>

            <div class="pt-6">
                <JoyfulBrandMotto />
            </div>
        </aside>

        <!-- Mobile Slide-Over Sidebar -->
        <Teleport to="body">
            <div
                v-if="mobileDrawerOpen"
                class="fixed inset-0 z-50 flex lg:hidden"
            >
                <div
                    class="fixed inset-0 bg-[#1A3668]/40 backdrop-blur-xs"
                    @click="mobileDrawerOpen = false"
                />
                <aside
                    class="relative z-10 flex h-full w-72 max-w-[85vw] flex-col justify-between overflow-y-auto bg-white px-4 py-6 shadow-2xl"
                >
                    <div>
                        <div class="flex items-center justify-between px-2">
                            <Link :href="home()" class="flex flex-col items-start">
                                <img
                                    :src="logo"
                                    alt="Our Learning Corner"
                                    class="h-11 w-auto object-contain"
                                />
                                <span class="mt-1 font-serif text-xs italic text-[#0EA5A4]">
                                    With Teacher Jacq
                                </span>
                            </Link>
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-[#64748B] hover:bg-[#F4F8FB]"
                                aria-label="Close navigation"
                                @click="mobileDrawerOpen = false"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="mt-6" @click="mobileDrawerOpen = false">
                            <slot name="sidebar" />
                        </div>
                    </div>

                    <div class="pt-6">
                        <JoyfulBrandMotto />
                    </div>
                </aside>
            </div>
        </Teleport>

        <!-- Right Independently Scrollable Section -->
        <div class="flex h-screen min-w-0 flex-1 flex-col overflow-y-auto">
            <!-- Compact Utility Bar (No heavy top navbar) -->
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 pt-5 pb-2 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[#DCE7F0] bg-white text-[#1A3668] shadow-2xs lg:hidden"
                        aria-label="Open navigation menu"
                        @click="mobileDrawerOpen = true"
                    >
                        <Menu class="h-4 w-4" />
                    </button>

                    <nav
                        v-if="breadcrumbs && breadcrumbs.length > 0"
                        aria-label="Breadcrumb"
                        class="flex min-w-0 items-center gap-1.5 truncate text-xs text-[#64748B]"
                    >
                        <template v-for="(crumb, index) in breadcrumbs" :key="crumb.label">
                            <ChevronRight
                                v-if="index > 0"
                                class="h-3.5 w-3.5 shrink-0 text-[#94A3B8]"
                            />
                            <Link
                                v-if="crumb.href && index < breadcrumbs.length - 1"
                                :href="crumb.href"
                                class="truncate transition hover:text-[#1A3668]"
                            >
                                {{ crumb.label }}
                            </Link>
                            <span
                                v-else
                                class="truncate"
                                :class="
                                    index === breadcrumbs.length - 1
                                        ? 'font-semibold text-[#1A3668]'
                                        : ''
                                "
                            >
                                {{ crumb.label }}
                            </span>
                        </template>
                    </nav>
                </div>

                <div v-if="user" class="flex shrink-0 items-center gap-3">
                    <span
                        class="relative inline-flex h-9 w-9 items-center justify-center rounded-full bg-white text-[#475569] shadow-2xs ring-1 ring-[#E2ECF4]"
                        title="Notifications"
                    >
                        <Bell class="h-4 w-4" />
                        <span class="absolute top-2 right-2 h-2 w-2 rounded-full bg-[#E93578]" />
                    </span>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full bg-white py-1 pr-3 pl-1 text-left shadow-2xs ring-1 ring-[#E2ECF4] transition hover:ring-[#0EA5A4]"
                            >
                                <Avatar class="size-7 overflow-hidden rounded-full">
                                    <AvatarImage
                                        v-if="user.avatar"
                                        :src="user.avatar"
                                        :alt="user.name"
                                    />
                                    <AvatarFallback class="rounded-full bg-[#0EA5A4] text-xs font-bold text-white">
                                        {{ getInitials(user.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <span class="hidden text-xs font-semibold text-[#1A3668] sm:inline">
                                    {{ user.name }}
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 text-[#64748B]" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>

            <!-- Main Scrollable Content -->
            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-4 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
        <Toaster position="top-right" />
    </div>
</template>
