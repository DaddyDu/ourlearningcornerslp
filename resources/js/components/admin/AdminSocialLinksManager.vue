<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ExternalLink, Globe, MoreHorizontal, Pencil, Plus, Share2, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { destroy, store, update } from '@/routes/admin/social-links';
import type { AdminModulePermissions, AdminSocialLinkItem } from '@/types/admin';

const props = defineProps<{
    socialLinks: AdminSocialLinkItem[];
    permissions?: AdminModulePermissions;
}>();

const createOpen = ref(false);
const createForm = useForm({
    platform: 'Facebook',
    label: '',
    url: '',
    is_active: true,
    sort_order: props.socialLinks.length + 1,
});

function openCreateModal(): void {
    createForm.reset();
    createForm.platform = 'Facebook';
    createForm.is_active = true;
    createForm.sort_order = props.socialLinks.length + 1;
    createForm.clearErrors();
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

const editingLink = ref<AdminSocialLinkItem | null>(null);
const editForm = useForm({
    platform: '',
    label: '',
    url: '',
    is_active: true,
    sort_order: 1,
});

function openEditModal(link: AdminSocialLinkItem): void {
    editingLink.value = link;
    editForm.platform = link.platform;
    editForm.label = link.label;
    editForm.url = link.url;
    editForm.is_active = link.is_active;
    editForm.sort_order = link.sort_order;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingLink.value) {
        return;
    }

    editForm.put(update.url(editingLink.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingLink.value = null;
        },
    });
}

const deleteForm = useForm({});
const deletingLink = ref<AdminSocialLinkItem | null>(null);

function confirmDelete(): void {
    if (!deletingLink.value) {
        return;
    }

    deleteForm.delete(destroy.url(deletingLink.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingLink.value = null;
        },
    });
}

const platformSuggestions = [
    'Facebook',
    'Instagram',
    'YouTube',
    'TikTok',
    'Messenger',
    'LinkedIn',
    'Website',
];
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
            <div class="flex items-center gap-2.5">
                <Share2 class="h-5 w-5 text-[#0EA5A4]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Social Media Links</h2>
                    <p class="text-xs text-[#475569]">
                        Add social media pages or contact links displayed in the Contact section of the Welcome page.
                    </p>
                </div>
            </div>

            <button
                v-if="permissions?.write !== false"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                @click="openCreateModal"
            >
                <Plus class="h-3.5 w-3.5" />
                <span>Add Social Link</span>
            </button>
        </div>

        <div v-if="socialLinks.length > 0" class="divide-y divide-[#E2ECF4]">
            <div
                v-for="link in socialLinks"
                :key="link.id"
                class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm transition hover:bg-[#F4F8FB]/60"
            >
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#E6F7F7] text-[#0EA5A4]">
                        <Globe class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-[#1A3668]">{{ link.platform }}</p>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                :class="link.is_active ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ link.is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-[#475569]">
                            {{ link.label }} · <span class="text-[#64748B]">{{ link.url }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        :href="link.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                    >
                        <span>Visit</span>
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>

                    <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false">
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                aria-label="Social link actions"
                            >
                                <MoreHorizontal class="h-4 w-4" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-36">
                            <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditModal(link)">
                                <Pencil class="mr-2 h-3.5 w-3.5" />
                                Edit Link
                            </DropdownMenuItem>
                            <DropdownMenuSeparator v-if="permissions?.update !== false && permissions?.delete !== false" />
                            <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingLink = link">
                                <Trash2 class="mr-2 h-3.5 w-3.5" />
                                Delete
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </div>
        <p v-else class="px-6 py-10 text-center text-xs text-[#64748B]">
            No social media links configured yet. Click "Add Social Link" to display them on the Contact section.
        </p>

        <!-- Create Social Link Dialog -->
        <Dialog :open="createOpen" @update:open="createOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Social Media Link</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Shown in the Contact section of the Welcome page.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Platform</label>
                            <input
                                v-model="createForm.platform"
                                list="social-platforms"
                                type="text"
                                required
                                placeholder="e.g., Facebook"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <datalist id="social-platforms">
                                <option v-for="p in platformSuggestions" :key="p" :value="p" />
                            </datalist>
                            <InputError class="mt-1" :message="createForm.errors.platform" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="createForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Display Label / Handle</label>
                        <input
                            v-model="createForm.label"
                            type="text"
                            required
                            placeholder="e.g., @ourlearningcorner"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="createForm.errors.label" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Profile / Page URL</label>
                        <input
                            v-model="createForm.url"
                            type="url"
                            required
                            placeholder="https://facebook.com/..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="createForm.errors.url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="createForm.is_active" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Active (visible on Contact section)</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ createForm.processing ? 'Saving...' : 'Save Link' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Social Link Dialog -->
        <Dialog :open="editingLink !== null" @update:open="(open) => !open && (editingLink = null)">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Social Media Link</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Update platform, display label, or URL.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Platform</label>
                            <input
                                v-model="editForm.platform"
                                list="social-platforms"
                                type="text"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.platform" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="editForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Display Label / Handle</label>
                        <input
                            v-model="editForm.label"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.label" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Profile / Page URL</label>
                        <input
                            v-model="editForm.url"
                            type="url"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="editForm.is_active" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Active (visible on Contact section)</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingLink = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingLink !== null"
            title="Delete Social Media Link"
            :description="`Are you sure you want to delete &quot;${deletingLink?.platform ?? ''} (${deletingLink?.label ?? ''})&quot;?`"
            :processing="deleteForm.processing"
            @update:open="(open) => !open && (deletingLink = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
