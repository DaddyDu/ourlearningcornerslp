<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Loader2, X } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { buildAuthHeaders, CHUNK_SIZE } from '@/composables/useChunkedMaterialUpload';
import { store as screeningStore, uploadChunk as screeningUploadChunk } from '@/routes/enrollments/screening';
import type { ScreeningQuestionItem } from '@/types/parent';

const props = defineProps<{
    open: boolean;
    enrollmentId: number;
    workshopTitle: string;
    questions: ScreeningQuestionItem[];
}>();

const emit = defineEmits<{
    close: [];
}>();

const answerMap = reactive<Record<number, string>>({});
const checkboxMap = reactive<Record<number, string[]>>({});
const fileMap = reactive<Record<number, File | null>>({});

watch(
    () => props.questions,
    (questions) => {
        for (const q of questions) {
            if (!(q.id in answerMap)) {
                answerMap[q.id] = '';
            }
            if (q.field_type === 'checkbox' && !(q.id in checkboxMap)) {
                checkboxMap[q.id] = [];
            }
            if (q.field_type === 'file' && !(q.id in fileMap)) {
                fileMap[q.id] = null;
            }
        }
    },
    { immediate: true },
);

const form = useForm<{
    answers: Array<{ question_id: number; value: string; file: File | null }>;
}>({
    answers: [],
});

const uploadProgressText = ref<string | null>(null);
const uploadErrorText = ref<string | null>(null);
const isChunkUploading = ref(false);

function onFileChange(questionId: number, event: Event): void {
    const input = event.target as HTMLInputElement;
    fileMap[questionId] = input.files?.[0] ?? null;
    uploadErrorText.value = null;
}

async function uploadScreeningFileInChunks(file: File, label: string): Promise<string> {
    const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
    const uploadId = `${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

    for (let index = 0; index < totalChunks; index++) {
        const start = index * CHUNK_SIZE;
        const end = Math.min(file.size, start + CHUNK_SIZE);
        const chunkBlob = file.slice(start, end);

        const chunkForm = new FormData();
        chunkForm.append('upload_id', uploadId);
        chunkForm.append('chunk_index', String(index));
        chunkForm.append('total_chunks', String(totalChunks));
        chunkForm.append('original_name', file.name);
        chunkForm.append('chunk', chunkBlob, `${file.name}.part${index}`);

        const res = await fetch(screeningUploadChunk.url(props.enrollmentId), {
            method: 'POST',
            headers: buildAuthHeaders(),
            credentials: 'same-origin',
            body: chunkForm,
        });

        if (!res.ok) {
            if (res.status === 413) {
                throw new Error('Upload rejected by the production server. Please use a smaller file.');
            }

            const err = (await res.json().catch(() => ({}))) as { message?: string };
            throw new Error(err.message || `Failed uploading ${label}.`);
        }

        const pct = Math.round(((index + 1) / totalChunks) * 100);
        uploadProgressText.value = `Uploading ${file.name} (${pct}%)...`;

        if (index === totalChunks - 1) {
            const data = (await res.json()) as { path: string };
            return data.path;
        }
    }

    throw new Error(`Failed uploading ${label}.`);
}

async function submit(): Promise<void> {
    uploadErrorText.value = null;
    uploadProgressText.value = null;

    const uploadedPaths: Record<number, string> = {};
    const fileQuestions = props.questions.filter((q) => q.field_type === 'file' && fileMap[q.id]);

    if (fileQuestions.length > 0) {
        isChunkUploading.value = true;
        try {
            for (const q of fileQuestions) {
                const file = fileMap[q.id];
                if (file) {
                    uploadProgressText.value = `Uploading ${file.name} (0%)...`;
                    uploadedPaths[q.id] = await uploadScreeningFileInChunks(file, q.question_text);
                }
            }
        } catch (err) {
            uploadErrorText.value = err instanceof Error ? err.message : 'File upload failed.';
            uploadProgressText.value = null;
            isChunkUploading.value = false;
            return;
        }
        isChunkUploading.value = false;
        uploadProgressText.value = null;
    }

    form.answers = props.questions.map((question) => ({
        question_id: question.id,
        value:
            question.field_type === 'checkbox'
                ? (checkboxMap[question.id] ?? []).join(', ')
                : question.field_type === 'file'
                  ? (uploadedPaths[question.id] ?? '')
                  : (answerMap[question.id] ?? ''),
        file: null,
    }));

    form.post(screeningStore.url(props.enrollmentId), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
    });
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1A3668]/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="screening-modal-title"
        >
            <div
                class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-[#DCE7F0] bg-[#F4F8FB] p-6 text-[#1A3668] shadow-2xl sm:p-8"
            >
                <button
                    type="button"
                    class="absolute top-5 right-5 rounded-full border border-[#DCE7F0] bg-white p-2 text-[#64748B] transition hover:text-[#1A3668]"
                    aria-label="Close screening form"
                    @click="emit('close')"
                >
                    <X class="h-4 w-4" />
                </button>

                <span
                    class="inline-flex items-center rounded-full bg-[#FDF2F7] px-3 py-1 text-xs font-semibold text-[#E93578]"
                >
                    Stage 1 · Screening Intake
                </span>
                <h2
                    id="screening-modal-title"
                    class="mt-3 text-2xl font-bold tracking-tight text-[#1A3668]"
                >
                    {{ workshopTitle }}
                </h2>
                <p class="mt-1 text-sm text-[#475569]">
                    Share your child’s communication profile so Teacher Jacq can match your family to the right cohort.
                </p>

                <form class="mt-6 space-y-5" @submit.prevent="submit">
                    <div
                        v-for="(question, index) in questions"
                        :key="question.id"
                        class="rounded-2xl border border-[#DCE7F0] bg-white p-4 shadow-2xs"
                    >
                        <label class="block text-sm font-semibold text-[#1A3668]">
                            {{ index + 1 }}. {{ question.question_text }}
                            <span v-if="question.is_required" class="text-[#E93578]">*</span>
                        </label>

                        <input
                            v-if="question.field_type === 'text'"
                            v-model="answerMap[question.id]"
                            type="text"
                            :required="question.is_required"
                            placeholder="Type your answer..."
                            class="mt-2.5 w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] placeholder:text-[#94A3B8] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                        />

                        <textarea
                            v-else-if="question.field_type === 'textarea'"
                            v-model="answerMap[question.id]"
                            rows="3"
                            :required="question.is_required"
                            placeholder="Type your answer..."
                            class="mt-2.5 w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] placeholder:text-[#94A3B8] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                        />

                        <select
                            v-else-if="question.field_type === 'select'"
                            v-model="answerMap[question.id]"
                            :required="question.is_required"
                            class="mt-2.5 w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                        >
                            <option value="" disabled>Select an option...</option>
                            <option v-for="option in question.options" :key="option" :value="option">
                                {{ option }}
                            </option>
                        </select>

                        <div v-else-if="question.field_type === 'radio'" class="mt-3 space-y-2">
                            <label
                                v-for="option in question.options"
                                :key="option"
                                class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm transition"
                                :class="
                                    answerMap[question.id] === option
                                        ? 'border-[#0EA5A4] bg-[#E6F7F7]/60 font-medium text-[#1A3668]'
                                        : 'border-[#DCE7F0] bg-[#F4F8FB] text-[#1A3668] hover:border-[#0EA5A4]/50'
                                "
                            >
                                <input
                                    v-model="answerMap[question.id]"
                                    type="radio"
                                    :name="`question_${question.id}`"
                                    :value="option"
                                    :required="question.is_required"
                                    class="accent-[#0EA5A4]"
                                />
                                <span>{{ option }}</span>
                            </label>
                        </div>

                        <div v-else-if="question.field_type === 'checkbox'" class="mt-3 space-y-2">
                            <label
                                v-for="option in question.options"
                                :key="option"
                                class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm transition"
                                :class="
                                    (checkboxMap[question.id] ?? []).includes(option)
                                        ? 'border-[#0EA5A4] bg-[#E6F7F7]/60 font-medium text-[#1A3668]'
                                        : 'border-[#DCE7F0] bg-[#F4F8FB] text-[#1A3668] hover:border-[#0EA5A4]/50'
                                "
                            >
                                <input
                                    v-model="checkboxMap[question.id]"
                                    type="checkbox"
                                    :value="option"
                                    class="h-4 w-4 rounded accent-[#0EA5A4]"
                                />
                                <span>{{ option }}</span>
                            </label>
                        </div>

                        <div v-else-if="question.field_type === 'file'" class="mt-2.5 space-y-2">
                            <input
                                type="file"
                                accept="image/*,video/*"
                                :required="question.is_required"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-2 text-xs text-[#1A3668] file:mr-3 file:rounded-full file:border-0 file:bg-[#E6F7F7] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#0EA5A4] hover:file:bg-[#0EA5A4] hover:file:text-white"
                                @change="onFileChange(question.id, $event)"
                            />
                            <p v-if="fileMap[question.id]" class="text-xs font-medium text-[#0EA5A4]">
                                Selected: {{ fileMap[question.id]?.name }}
                            </p>
                            <p v-else class="text-[11px] text-[#64748B]">
                                Accepted formats: JPG, PNG, GIF, WEBP, MP4, MOV, WEBM.
                            </p>
                        </div>

                        <InputError
                            class="mt-1.5"
                            :message="(form.errors as Record<string, string>)[`answers.${question.id}`]"
                        />
                    </div>

                    <div
                        v-if="uploadProgressText"
                        class="flex items-center gap-2 rounded-xl border border-[#BCE8E8] bg-[#E6F7F7] px-4 py-2.5 text-xs font-semibold text-[#0EA5A4]"
                    >
                        <Loader2 class="h-4 w-4 animate-spin shrink-0" />
                        <span>{{ uploadProgressText }}</span>
                    </div>

                    <InputError :message="uploadErrorText ?? undefined" />

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            :disabled="isChunkUploading || form.processing"
                            class="rounded-full border border-[#DCE7F0] bg-white px-5 py-2.5 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:opacity-50"
                            @click="emit('close')"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isChunkUploading || form.processing"
                            class="rounded-full bg-[#E93578] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ isChunkUploading ? 'Uploading File...' : form.processing ? 'Submitting...' : 'Submit Screening Form' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
