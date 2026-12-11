<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ListChecks, MoreHorizontal, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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
import { destroy, store, update as updateQuestion } from '@/routes/admin/screening-questions';
import type { AdminModulePermissions, AdminQuestionItem, AdminWorkshopItem } from '@/types/admin';

const props = defineProps<{
    workshops: AdminWorkshopItem[];
    permissions?: AdminModulePermissions;
}>();

const selectedWorkshopId = ref<number>(props.workshops[0]?.id ?? 0);

const activeWorkshop = computed(
    () => props.workshops.find((w) => w.id === selectedWorkshopId.value) ?? props.workshops[0] ?? null,
);

const createModalOpen = ref(false);
const optionsText = ref('');
const questionSearch = ref('');

const filteredQuestions = computed(() => {
    const questions = activeWorkshop.value?.screening_questions ?? [];
    const q = questionSearch.value.trim().toLowerCase();

    if (q === '') {
        return questions;
    }

    return questions.filter((item) =>
        `${item.question_text} ${item.field_type} ${item.options.join(' ')}`.toLowerCase().includes(q),
    );
});

const form = useForm({
    workshop_id: props.workshops[0]?.id ?? 0,
    question_text: '',
    field_type: 'text' as 'text' | 'textarea' | 'select' | 'radio' | 'checkbox' | 'file',
    options: [] as string[],
    is_required: true,
    sort_order: 1,
});

watch(selectedWorkshopId, () => {
    form.clearErrors();
});

function openCreateModal(): void {
    form.sort_order = (activeWorkshop.value?.screening_questions.length ?? 0) + 1;
    form.clearErrors();
    createModalOpen.value = true;
}

function submit(): void {
    if (!activeWorkshop.value) {
        return;
    }

    form.workshop_id = activeWorkshop.value.id;
    form.options =
        form.field_type === 'select' || form.field_type === 'radio' || form.field_type === 'checkbox'
            ? optionsText.value
                  .split('\n')
                  .map((item) => item.trim())
                  .filter(Boolean)
            : [];

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('question_text');
            optionsText.value = '';
            createModalOpen.value = false;
        },
    });
}

const deleteForm = useForm({});
const deletingQuestion = ref<AdminQuestionItem | null>(null);

function confirmDeleteQuestion(): void {
    if (!deletingQuestion.value) {
        return;
    }

    deleteForm.delete(destroy.url(deletingQuestion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingQuestion.value = null;
        },
    });
}

const editingQuestion = ref<AdminQuestionItem | null>(null);
const editOptionsText = ref('');

const editForm = useForm({
    question_text: '',
    field_type: 'text' as 'text' | 'textarea' | 'select' | 'radio' | 'checkbox' | 'file',
    options: [] as string[],
    is_required: true,
    sort_order: 1,
});

function openEditQuestion(question: AdminQuestionItem): void {
    editingQuestion.value = question;
    editForm.question_text = question.question_text;
    editForm.field_type = question.field_type;
    editForm.options = [...question.options];
    editOptionsText.value = question.options.join('\n');
    editForm.is_required = question.is_required;
    editForm.sort_order = question.sort_order;
    editForm.clearErrors();
}

function submitEditQuestion(): void {
    if (!editingQuestion.value) {
        return;
    }

    editForm.options =
        editForm.field_type === 'select' || editForm.field_type === 'radio' || editForm.field_type === 'checkbox'
            ? editOptionsText.value
                  .split('\n')
                  .map((item) => item.trim())
                  .filter(Boolean)
            : [];

    editForm.put(updateQuestion.url(editingQuestion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingQuestion.value = null;
        },
    });
}
</script>

<template>
    <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] pb-4">
            <div class="flex items-center gap-2">
                <ListChecks class="h-5 w-5 text-[#0EA5A4]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Screening Form Builder</h2>
                    <p class="text-xs text-[#475569]">Configure Stage 1 intake questions per workshop.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                    <input
                        v-model="questionSearch"
                        type="text"
                        placeholder="Search questions..."
                        class="w-40 rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-2 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none sm:w-48"
                    />
                </div>
                <select
                    v-model.number="selectedWorkshopId"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2 text-sm font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option v-for="w in workshops" :key="w.id" :value="w.id">{{ w.title }}</option>
                </select>
                <button
                    v-if="activeWorkshop && permissions?.write !== false"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                    @click="openCreateModal"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Add Question</span>
                </button>
            </div>
        </div>

        <div v-if="activeWorkshop" class="mt-4">
            <div v-if="filteredQuestions.length > 0" class="divide-y divide-[#E2ECF4]">
                <div
                    v-for="question in filteredQuestions"
                    :key="question.id"
                    class="flex items-start justify-between gap-4 py-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-[#1A3668]">
                            {{ question.sort_order }}. {{ question.question_text }}
                        </p>
                        <p class="mt-1 text-xs text-[#475569]">
                            Type: {{ question.field_type }} ·
                            {{ question.is_required ? 'Required' : 'Optional' }}
                            <span v-if="question.options.length > 0">
                                · Options: {{ question.options.join(', ') }}
                            </span>
                        </p>
                    </div>

                    <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false">
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                aria-label="Question actions"
                            >
                                <MoreHorizontal class="h-4 w-4" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-40">
                            <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditQuestion(question)">
                                <Pencil class="mr-2 h-3.5 w-3.5" />
                                Edit Question
                            </DropdownMenuItem>
                            <DropdownMenuSeparator v-if="permissions?.update !== false && permissions?.delete !== false" />
                            <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingQuestion = question">
                                <Trash2 class="mr-2 h-3.5 w-3.5" />
                                Delete
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
            <p v-else class="py-8 text-center text-xs text-[#64748B]">
                No screening questions configured for this workshop yet.
            </p>
        </div>

        <!-- Add Screening Question Dialog -->
        <Dialog :open="createModalOpen" @update:open="createModalOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Screening Question</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ activeWorkshop?.title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Question Text</label>
                        <input
                            v-model="form.question_text"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.question_text" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Field Type</label>
                            <select
                                v-model="form.field_type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="text">Text</option>
                                <option value="textarea">Textarea</option>
                                <option value="select">Dropdown Select</option>
                                <option value="radio">Radio Choice</option>
                                <option value="checkbox">Checkbox (Multiple Choice)</option>
                                <option value="file">Video / Image Upload</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.field_type" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Order</label>
                            <input
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="form.errors.sort_order" />
                        </div>
                    </div>

                    <div v-if="form.field_type === 'select' || form.field_type === 'radio' || form.field_type === 'checkbox'">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                            Options (one per line)
                        </label>
                        <textarea
                            v-model="optionsText"
                            rows="3"
                            placeholder="Option 1&#10;Option 2"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.options" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="form.is_required" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Required question</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createModalOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ form.processing ? 'Adding...' : 'Add Question' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog :open="editingQuestion !== null" @update:open="(open) => !open && (editingQuestion = null)">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Screening Question</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Update question wording, type, or display order.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEditQuestion">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Question Text</label>
                        <input
                            v-model="editForm.question_text"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.question_text" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Field Type</label>
                            <select
                                v-model="editForm.field_type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="text">Text</option>
                                <option value="textarea">Textarea</option>
                                <option value="select">Dropdown Select</option>
                                <option value="radio">Radio Choice</option>
                                <option value="checkbox">Checkbox (Multiple Choice)</option>
                                <option value="file">Video / Image Upload</option>
                            </select>
                            <InputError class="mt-1" :message="editForm.errors.field_type" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Order</label>
                            <input
                                v-model.number="editForm.sort_order"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.sort_order" />
                        </div>
                    </div>

                    <div v-if="editForm.field_type === 'select' || editForm.field_type === 'radio' || editForm.field_type === 'checkbox'">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                            Options (one per line)
                        </label>
                        <textarea
                            v-model="editOptionsText"
                            rows="3"
                            placeholder="Option 1&#10;Option 2"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.options" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="editForm.is_required" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Required question</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingQuestion = null"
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
            :open="deletingQuestion !== null"
            title="Delete Question"
            :description="`Are you sure you want to delete &quot;${deletingQuestion?.question_text ?? ''}&quot;?`"
            :processing="deleteForm.processing"
            @update:open="(open) => !open && (deletingQuestion = null)"
            @confirm="confirmDeleteQuestion"
        />
    </div>
</template>
