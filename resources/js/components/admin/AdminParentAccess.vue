<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { KeyRound, Lock, Search, ShieldCheck, Unlock } from '@lucide/vue';
import { ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { lock as setLocked, resetPassword, verifyEmail } from '@/routes/admin/parent-access';
import type { AdminParentAccessItem, PaginatedData } from '@/types/admin';

const props = defineProps<{
    parents: PaginatedData<AdminParentAccessItem>;
    canUpdate?: boolean;
    initialSearch?: string;
}>();

const emit = defineEmits<{
    navigate: [params: Record<string, string | number | null>];
}>();

const searchQuery = ref(props.initialSearch ?? '');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        emit('navigate', { parent_search: value.trim(), parents_page: 1 });
    }, 250);
});

const selectedParent = ref<AdminParentAccessItem | null>(null);

const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});

function openResetModal(parent: AdminParentAccessItem): void {
    selectedParent.value = parent;
    passwordForm.reset();
    passwordForm.clearErrors();
}

const verifyEmailForm = useForm({});

function verifyParentEmail(parent: AdminParentAccessItem): void {
    verifyEmailForm.post(verifyEmail.url(parent.id), {
        preserveScroll: true,
    });
}

const lockForm = useForm({
    is_locked: false,
});

function toggleParentLock(parent: AdminParentAccessItem): void {
    lockForm.is_locked = !parent.is_locked;
    lockForm.put(setLocked.url(parent.id), {
        preserveScroll: true,
    });
}

function submitPasswordReset(): void {
    if (!selectedParent.value) {
        return;
    }

    passwordForm.post(resetPassword.url(selectedParent.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedParent.value = null;
            passwordForm.reset();
        },
    });
}
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
            <div class="flex items-center gap-2.5">
                <KeyRound class="h-5 w-5 text-[#E93578]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Parent Access &amp; Password Reset</h2>
                    <p class="text-xs text-[#475569]">
                        Assist parents who forgot their password by setting a new temporary or custom portal password.
                    </p>
                </div>
            </div>

            <div class="relative">
                <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search parent name, email, phone..."
                    class="w-64 rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                />
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                    <tr>
                        <th class="px-5 py-3">Parent</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3">Verification</th>
                        <th class="px-5 py-3">Enrollments</th>
                        <th class="px-5 py-3">Joined</th>
                        <th v-if="canUpdate !== false" class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECF4]">
                    <tr v-for="parent in parents.data" :key="parent.id" class="transition hover:bg-[#F4F8FB]/60">
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-[#1A3668]">{{ parent.name }}</p>
                            <p class="text-xs text-[#64748B]">{{ parent.email }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#475569]">
                            {{ parent.phone ?? '—' }}
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-col items-start gap-1">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                    :class="parent.email_verified_at ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-amber-100 text-amber-800'"
                                >
                                    {{ parent.email_verified_at ? 'Verified' : 'Unverified' }}
                                </span>
                                <span
                                    v-if="parent.is_locked"
                                    class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700"
                                >
                                    Locked
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full bg-[#E6F7F7] px-2.5 py-0.5 text-xs font-semibold text-[#0EA5A4]">
                                {{ parent.enrollments_count }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#64748B]">
                            {{ parent.created_at ?? '—' }}
                        </td>
                        <td v-if="canUpdate !== false" class="px-5 py-3.5 text-right">
                            <div class="flex justify-end gap-2">
                            <button
                                v-if="!parent.email_verified_at"
                                type="button"
                                :disabled="verifyEmailForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-full border border-[#A7D8D5] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#E6F7F7] disabled:opacity-60"
                                @click="verifyParentEmail(parent)"
                            >
                                <ShieldCheck class="h-3.5 w-3.5" />
                                <span>Verify Email</span>
                            </button>
                            <button
                                type="button"
                                :disabled="lockForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition disabled:opacity-60"
                                :class="parent.is_locked ? 'border-[#A7D8D5] bg-white text-[#0EA5A4] hover:bg-[#E6F7F7]' : 'border-red-200 bg-white text-red-700 hover:bg-red-50'"
                                @click="toggleParentLock(parent)"
                            >
                                <Unlock v-if="parent.is_locked" class="h-3.5 w-3.5" />
                                <Lock v-else class="h-3.5 w-3.5" />
                                <span>{{ parent.is_locked ? 'Unlock' : 'Lock' }}</span>
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                                @click="openResetModal(parent)"
                            >
                                <KeyRound class="h-3.5 w-3.5" />
                                <span>Reset Password</span>
                            </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="parents.data.length === 0">
                        <td colspan="6" class="px-5 py-10 text-center text-xs text-[#64748B]">
                            No parent accounts match your search.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AdminPagination
            :current-page="parents.current_page"
            :last-page="parents.last_page"
            :from="parents.from"
            :to="parents.to"
            :total="parents.total"
            item-label="parents"
            @change="emit('navigate', { parents_page: $event })"
        />

        <!-- Reset Parent Password Dialog -->
        <Dialog :open="selectedParent !== null" @update:open="(open) => !open && (selectedParent = null)">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Reset Parent Password</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Set a new password for <strong class="text-[#1A3668]">{{ selectedParent?.name }}</strong> ({{ selectedParent?.email }}).
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitPasswordReset">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">New Password</label>
                        <input
                            v-model="passwordForm.password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="passwordForm.errors.password" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Confirm New Password</label>
                        <input
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="selectedParent = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ passwordForm.processing ? 'Updating...' : 'Update Password' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
