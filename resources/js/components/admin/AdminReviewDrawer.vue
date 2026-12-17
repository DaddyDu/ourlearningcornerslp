<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { assign } from '@/routes/admin/enrollments';
import type { AdminEnrollmentItem, AdminGroupItem } from '@/types/admin';

const props = defineProps<{
    enrollment: AdminEnrollmentItem | null;
    groups: AdminGroupItem[];
    canAssign?: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm({
    workshop_group_id: '' as number | '',
    admin_notes: '',
    recording_access_days: 90,
});

const workshopGroups = computed(() => {
    if (!props.enrollment) {
        return [];
    }

    return props.groups.filter((g) => g.workshop_id === props.enrollment?.workshop_id);
});

watch(
    () => props.enrollment,
    (enrollment) => {
        if (enrollment) {
            form.workshop_group_id = enrollment.workshop_group_id ?? '';
            form.admin_notes = enrollment.admin_notes ?? '';
            form.recording_access_days = enrollment.recording_access_days ?? 90;
            form.clearErrors();
        }
    },
    { immediate: true },
);

function submit(): void {
    if (!props.enrollment) {
        return;
    }

    form.post(assign.url(props.enrollment.id), {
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
            v-if="enrollment"
            class="fixed inset-0 z-50 flex justify-end bg-[#1A3668]/40 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="flex h-full w-full max-w-xl flex-col overflow-y-auto border-l border-[#DCE7F0] bg-[#F4F8FB] p-6 shadow-2xl sm:p-8"
            >
                <div class="flex items-start justify-between gap-4 border-b border-[#DCE7F0] pb-4">
                    <div>
                        <span
                            class="inline-flex items-center rounded-full bg-[#FDF2F7] px-3 py-1 text-xs font-semibold text-[#E93578]"
                        >
                            Stage {{ enrollment.onboarding_stage }} · Screening Review
                        </span>
                        <h2 class="mt-2 text-xl font-bold text-[#1A3668]">
                            {{ enrollment.user_name }}
                        </h2>
                        <p class="text-xs text-[#475569]">
                            {{ enrollment.user_email }} · {{ enrollment.workshop_title }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full border border-[#DCE7F0] bg-white p-2 text-[#64748B] hover:text-[#1A3668]"
                        aria-label="Close review drawer"
                        @click="emit('close')"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <h3 class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                        Screening Responses
                    </h3>

                    <div v-if="enrollment.answers.length > 0" class="space-y-3">
                        <div
                            v-for="answer in enrollment.answers"
                            :key="answer.question_id"
                            class="rounded-2xl border border-[#DCE7F0] bg-white p-4"
                        >
                            <p class="text-xs font-semibold text-[#64748B]">
                                {{ answer.question_text }}
                            </p>
                            <div v-if="answer.field_type === 'file' && answer.file_url" class="mt-2 space-y-2">
                                <video
                                    v-if="answer.is_video"
                                    :src="answer.file_url"
                                    controls
                                    playsinline
                                    class="max-h-64 w-full rounded-xl bg-black"
                                />
                                <img
                                    v-else-if="answer.is_image"
                                    :src="answer.file_url"
                                    :alt="answer.question_text"
                                    class="max-h-64 w-auto rounded-xl border border-[#DCE7F0] object-contain"
                                />
                                <a
                                    :href="answer.file_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#0EA5A4] hover:underline"
                                >
                                    Open uploaded file in new tab
                                </a>
                            </div>
                            <p v-else class="mt-1 text-sm font-medium text-[#1A3668]">
                                {{ answer.value || '—' }}
                            </p>
                        </div>
                    </div>
                    <p
                        v-else
                        class="rounded-2xl border border-dashed border-[#DCE7F0] bg-white p-4 text-sm text-[#64748B]"
                    >
                        Parent has not submitted screening responses yet (Stage 1).
                    </p>
                </div>

                <div
                    v-if="enrollment.is_recorded_seminar"
                    class="mt-6 rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-xs text-[#0EA5A4]"
                >
                    This is a recorded seminar enrollment. The parent is automatically enrolled with immediate access upon payment—no group assignment is required.
                </div>

                <form
                    v-else-if="enrollment.onboarding_stage >= 2 && canAssign !== false"
                    class="mt-6 space-y-4 border-t border-[#DCE7F0] pt-5"
                    @submit.prevent="submit"
                >
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                            Assign Cohort Group
                        </label>
                        <select
                            v-model="form.workshop_group_id"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="" disabled>Select a group...</option>
                            <option
                                v-for="group in workshopGroups"
                                :key="group.id"
                                :value="group.id"
                            >
                                {{ group.name }} ({{ group.remaining_slots }} / {{ group.capacity }} slots left)
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.workshop_group_id" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                            Recording Access Window (Days)
                        </label>
                        <input
                            v-model.number="form.recording_access_days"
                            type="number"
                            min="1"
                            max="3650"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.recording_access_days" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                            Internal Clinical Notes
                        </label>
                        <textarea
                            v-model="form.admin_notes"
                            rows="3"
                            placeholder="Notes for cohort matching..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.admin_notes" />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#E93578] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        <span>{{ form.processing ? 'Assigning...' : 'Approve & Assign Group' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </Teleport>
</template>
