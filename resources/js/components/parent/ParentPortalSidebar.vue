<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Folder, Home, MessageSquare, User } from '@lucide/vue';
import logo from '../../../assets/icons/logo.png';
import JoyfulBrandMotto from '@/components/JoyfulBrandMotto.vue';
import { home } from '@/routes';
import { edit as editProfile } from '@/routes/profile';

export type ParentNavSection = 'learning' | 'resources' | 'feedback';

defineProps<{
    activeSection: ParentNavSection;
}>();

defineEmits<{
    select: [section: ParentNavSection];
}>();

const navItems: Array<{
    id: ParentNavSection;
    label: string;
    icon: typeof Home;
}> = [
    { id: 'learning', label: 'My Learning', icon: Home },
    { id: 'resources', label: 'My Resources', icon: Folder },
    { id: 'feedback', label: 'My Feedback', icon: MessageSquare },
];
</script>

<template>
    <!-- Mobile Horizontal Pills -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#DCE7F0] bg-white px-4 py-3 lg:hidden">
        <button
            v-for="item in navItems"
            :key="item.id"
            type="button"
            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition"
            :class="
                activeSection === item.id
                    ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                    : 'text-[#475569] hover:bg-[#F4F8FB]'
            "
            @click="$emit('select', item.id)"
        >
            <component :is="item.icon" class="h-4 w-4" />
            <span>{{ item.label }}</span>
        </button>

        <Link
            :href="editProfile()"
            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-[#475569] transition hover:bg-[#F4F8FB]"
        >
            <User class="h-4 w-4" />
            <span>My Account</span>
        </Link>
    </div>

    <!-- Desktop Left Sidebar matching mockup -->
    <aside
        class="hidden w-64 shrink-0 flex-col justify-between border-r border-[#E2ECF4] bg-white px-4 py-6 lg:flex"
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

            <nav aria-label="Parent portal navigation" class="mt-7 space-y-1.5">
                <button
                    v-for="item in navItems"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition"
                    :class="
                        activeSection === item.id
                            ? 'bg-[#E6F7F7] font-semibold text-[#0EA5A4]'
                            : 'text-[#334155] hover:bg-[#F4F8FB] hover:text-[#1A3668]'
                    "
                    @click="$emit('select', item.id)"
                >
                    <component
                        :is="item.icon"
                        class="h-4 w-4 shrink-0"
                        :class="activeSection === item.id ? 'text-[#0EA5A4]' : 'text-[#64748B]'"
                    />
                    <span>{{ item.label }}</span>
                </button>

                <Link
                    :href="editProfile()"
                    class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                >
                    <User class="h-4 w-4 shrink-0 text-[#64748B]" />
                    <span>My Account</span>
                </Link>
            </nav>
        </div>

        <div class="pt-6">
            <JoyfulBrandMotto />
        </div>
    </aside>
</template>
