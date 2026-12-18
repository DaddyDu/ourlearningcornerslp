<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CircleHelp, MoreHorizontal, Pencil, Plus, Trash2 } from '@lucide/vue';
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
import { destroy, store, update } from '@/routes/admin/faqs';
import type { AdminFaqItem, AdminModulePermissions } from '@/types/admin';

const props = defineProps<{
    faqs: AdminFaqItem[];
    permissions?: AdminModulePermissions;
}>();

const createOpen = ref(false);
const categories = [
    'About Our Learning Corner',
    'Seminars, Workshops & Learning Materials',
    'Registration & Payment',
    'Accessing Your Learning Materials',
    'Live Online Workshop Information',
    'Technical Support',
];

const createForm = useForm({
    question: '',
    answer: '',
    category: '',
    is_published: true,
    sort_order: props.faqs.length + 1,
});

function resetCreateForm(): void {
    createForm.question = '';
    createForm.answer = '';
    createForm.category = '';
    createForm.is_published = true;
    createForm.sort_order = props.faqs.length + 1;
    createForm.clearErrors();
}

function openCreate(): void {
    resetCreateForm();
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            resetCreateForm();
        },
    });
}

const editingFaq = ref<AdminFaqItem | null>(null);
const editForm = useForm({
    question: '',
    answer: '',
    category: categories[0],
    is_published: true,
    sort_order: 1,
});

function openEdit(faq: AdminFaqItem): void {
    editingFaq.value = faq;
    editForm.question = faq.question;
    editForm.answer = faq.answer;
    editForm.category = faq.category;
    editForm.is_published = faq.is_published;
    editForm.sort_order = faq.sort_order;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingFaq.value) {
        return;
    }

    editForm.put(update.url(editingFaq.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingFaq.value = null;
        },
    });
}

const deleteForm = useForm({});
const deletingFaq = ref<AdminFaqItem | null>(null);

function confirmDelete(): void {
    if (!deletingFaq.value) {
        return;
    }

    deleteForm.delete(destroy.url(deletingFaq.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingFaq.value = null;
        },
    });
}
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
            <div class="flex items-center gap-2.5">
                <CircleHelp class="h-5 w-5 text-[#0EA5A4]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Frequently Asked Questions</h2>
                    <p class="text-xs text-[#475569]">Manage FAQ questions and answers shown on the Welcome page.</p>
                </div>
            </div>

            <button
                v-if="permissions?.write !== false"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                @click="openCreate"
            >
                <Plus class="h-3.5 w-3.5" />
                <span>Add FAQ</span>
            </button>
        </div>

        <div v-if="faqs.length > 0" class="divide-y divide-[#E2ECF4]">
            <div v-for="faq in faqs" :key="faq.id" class="flex items-start justify-between gap-4 px-6 py-5">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-[#1A3668]">{{ faq.question }}</p>
                        <span class="rounded-full bg-[#F4F8FB] px-2 py-0.5 text-[10px] font-semibold text-[#475569]">{{ faq.category }}</span>
                        <span
                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                            :class="faq.is_published ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-amber-100 text-amber-800'"
                        >
                            {{ faq.is_published ? 'Published' : 'Hidden' }}
                        </span>
                        <span class="text-[10px] font-medium text-[#94A3B8]">Order {{ faq.sort_order }}</span>
                    </div>
                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-[#475569]">{{ faq.answer }}</p>
                </div>

                <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false">
                    <DropdownMenuTrigger as-child>
                        <button type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#64748B] hover:bg-[#F4F8FB]" aria-label="FAQ actions">
                            <MoreHorizontal class="h-4 w-4" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-36">
                        <DropdownMenuItem v-if="permissions?.update !== false" @click="openEdit(faq)">
                            <Pencil class="mr-2 h-3.5 w-3.5" /> Edit FAQ
                        </DropdownMenuItem>
                        <DropdownMenuSeparator v-if="permissions?.update !== false && permissions?.delete !== false" />
                        <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingFaq = faq">
                            <Trash2 class="mr-2 h-3.5 w-3.5" /> Delete
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
        <p v-else class="px-6 py-10 text-center text-xs text-[#64748B]">No FAQs configured yet. Click "Add FAQ" to create one.</p>

        <Dialog :open="createOpen" @update:open="createOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add FAQ</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">Shown on the public Welcome page when published.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Question</label>
                        <input v-model="createForm.question" type="text" required maxlength="255" class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        <InputError class="mt-1" :message="createForm.errors.question" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Answer</label>
                        <p class="mb-1 text-[11px] text-[#64748B]">For bullets, start each line with “-”, “•”, “*”, or a number such as “1.”.</p>
                        <textarea v-model="createForm.answer" required maxlength="5000" rows="5" class="w-full resize-y rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        <InputError class="mt-1" :message="createForm.errors.answer" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Category</label>
                        <select v-model="createForm.category" required class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none">
                            <option value="" disabled>Select a category</option>
                            <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                        </select>
                        <InputError class="mt-1" :message="createForm.errors.category" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input v-model.number="createForm.sort_order" type="number" min="0" max="1000" class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        </div>
                        <label class="mt-6 flex items-center gap-2 text-sm font-medium text-[#1A3668]">
                            <input v-model="createForm.is_published" type="checkbox" class="h-4 w-4 rounded border-[#DCE7F0] text-[#0EA5A4]" />
                            Published
                        </label>
                    </div>
                    <DialogFooter class="gap-2">
                        <button type="button" class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668]" @click="createOpen = false">Cancel</button>
                        <button type="submit" :disabled="createForm.processing" class="rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Add FAQ</button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog :open="editingFaq !== null" @update:open="editingFaq = $event ? editingFaq : null">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit FAQ</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">Update this published or hidden FAQ.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Question</label>
                        <input v-model="editForm.question" type="text" required maxlength="255" class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        <InputError class="mt-1" :message="editForm.errors.question" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Answer</label>
                        <p class="mb-1 text-[11px] text-[#64748B]">For bullets, start each line with “-”, “•”, “*”, or a number such as “1.”.</p>
                        <textarea v-model="editForm.answer" required maxlength="5000" rows="5" class="w-full resize-y rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        <InputError class="mt-1" :message="editForm.errors.answer" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Category</label>
                        <select v-model="editForm.category" required class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none">
                            <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                        </select>
                        <InputError class="mt-1" :message="editForm.errors.category" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input v-model.number="editForm.sort_order" type="number" min="0" max="1000" class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none" />
                        </div>
                        <label class="mt-6 flex items-center gap-2 text-sm font-medium text-[#1A3668]">
                            <input v-model="editForm.is_published" type="checkbox" class="h-4 w-4 rounded border-[#DCE7F0] text-[#0EA5A4]" />
                            Published
                        </label>
                    </div>
                    <DialogFooter class="gap-2">
                        <button type="button" class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668]" @click="editingFaq = null">Cancel</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Save Changes</button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingFaq !== null"
            title="Delete FAQ"
            :description="deletingFaq ? 'Remove FAQ: ' + deletingFaq.question + ' from the public FAQ section?' : ''"
            :processing="deleteForm.processing"
            @update:open="deletingFaq = $event ? deletingFaq : null"
            @confirm="confirmDelete"
        />
    </div>
</template>
