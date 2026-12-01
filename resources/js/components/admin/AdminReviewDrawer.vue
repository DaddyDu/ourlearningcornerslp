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
            class="fixed inset-0 z-50 flex justify-end bg-[#1F2D2B]/40 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="flex h-full w-full max-w-xl flex-col overflow-y-auto border-l border-[#E8E2D6] bg-[#FDFBF7] p-6 shadow-2xl sm:p-8"
            >
                <div class="flex items-start justify-between gap-4 border-b border-[#E8E2D6] pb-4">
                    <div>
                        <span
                            class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"
                        >
                            Stage {{ enrollment.onboarding_stage }} · Screening Review
                        </span>
                        <h2 class="mt-2 text-xl font-bold text-[#1F2D2B]">
                            {{ enrollment.user_name }}
                        </h2>
                        <p class="text-xs text-[#52635E]">
                            {{ enrollment.user_email }} · {{ enrollment.workshop_title }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full border border-[#E2DBD0] bg-white p-2 text-[#52635E] hover:text-[#1F2D2B]"
                        aria-label="Close review drawer"
                        @click="emit('close')"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <h3 class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                        Screening Responses
                    </h3>

                    <div v-if="enrollment.answers.length > 0" class="space-y-3">
                        <div
                            v-for="answer in enrollment.answers"
                            :key="answer.question_id"
                            class="rounded-2xl border border-[#E8E2D6] bg-white p-4"
                        >
                            <p class="text-xs font-semibold text-[#5A6D68]">
                                {{ answer.question_text }}
                            </p>
                            <p class="mt-1 text-sm font-medium text-[#1F2D2B]">
                                {{ answer.value || '—' }}
                            </p>
                        </div>
                    </div>
                    <p
                        v-else
                        class="rounded-2xl border border-dashed border-[#D8D1C5] bg-white p-4 text-sm text-[#6B7B76]"
                    >
                        Parent has not submitted screening responses yet (Stage 1).
                    </p>
                </div>

                <form
                    v-if="enrollment.onboarding_stage >= 2 && canAssign !== false"
                    class="mt-6 space-y-4 border-t border-[#E8E2D6] pt-5"
                    @submit.prevent="submit"
                >
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                            Assign Cohort Group
                        </label>
                        <select
                            v-model="form.workshop_group_id"
                            required
                            class="w-full rounded-xl border border-[#DCD5C8] bg-white px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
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
                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                            Recording Access Window (Days)
                        </label>
                        <input
                            v-model.number="form.recording_access_days"
                            type="number"
                            min="1"
                            max="3650"
                            class="w-full rounded-xl border border-[#DCD5C8] bg-white px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.recording_access_days" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                            Internal Clinical Notes
                        </label>
                        <textarea
                            v-model="form.admin_notes"
                            rows="3"
                            placeholder="Notes for cohort matching..."
                            class="w-full rounded-xl border border-[#DCD5C8] bg-white px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.admin_notes" />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#2F6F65] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#24584F] disabled:opacity-60"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        <span>{{ form.processing ? 'Assigning...' : 'Approve & Assign Group' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </Teleport>
</template>
