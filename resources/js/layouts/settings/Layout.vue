<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, ShieldCheck, User } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import JoyfulPortalShell from '@/components/JoyfulPortalShell.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
    },
    {
        title: 'Security',
        href: editSecurity(),
    },
    {
        title: 'Appearance',
        href: editAppearance(),
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <JoyfulPortalShell
        :breadcrumbs="[
            { label: 'My Learning', href: dashboard().url },
            { label: 'My Account' },
        ]"
    >
        <template #sidebar>
            <nav aria-label="Account navigation" class="space-y-1.5">
                <Link
                    :href="dashboard()"
                    class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                >
                    <Home class="h-4 w-4 shrink-0 text-[#64748B]" />
                    <span>My Learning</span>
                </Link>

                <Link
                    :href="editProfile()"
                    class="flex w-full items-center gap-3 rounded-xl bg-[#E6F7F7] px-3.5 py-2.5 text-sm font-semibold text-[#0EA5A4]"
                >
                    <User class="h-4 w-4 shrink-0 text-[#0EA5A4]" />
                    <span>My Account</span>
                </Link>

                <div v-if="isAdmin" class="border-t border-[#E2ECF4] pt-3">
                    <Link
                        :href="adminDashboard()"
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                    >
                        <ShieldCheck class="h-4 w-4 shrink-0 text-[#0EA5A4]" />
                        <span>Admin Portal</span>
                    </Link>
                </div>
            </nav>
        </template>

        <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs sm:p-8">
            <Heading
                title="My Account"
                description="Manage your profile and account settings"
            />

            <div class="flex flex-col lg:flex-row lg:space-x-12">
                <aside class="w-full max-w-xl lg:w-48">
                    <nav
                        class="flex flex-col space-y-1 space-x-0"
                        aria-label="Settings"
                    >
                        <Button
                            v-for="item in sidebarNavItems"
                            :key="toUrl(item.href)"
                            variant="ghost"
                            :class="[
                                'w-full justify-start',
                                { 'bg-[#E6F7F7] text-[#0EA5A4] font-semibold': isCurrentOrParentUrl(item.href) },
                            ]"
                            as-child
                        >
                            <Link :href="item.href">
                                <component :is="item.icon" class="h-4 w-4" />
                                {{ item.title }}
                            </Link>
                        </Button>
                    </nav>
                </aside>

                <Separator class="my-6 lg:hidden" />

                <div class="flex-1 md:max-w-2xl">
                    <section class="max-w-xl space-y-12">
                        <slot />
                    </section>
                </div>
            </div>
        </div>
    </JoyfulPortalShell>
</template>
