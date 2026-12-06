<script setup lang="ts">
import { ArrowRight, CheckCircle2, ClipboardList, Clock, PlayCircle, Users } from '@lucide/vue';
import type { ParentEnrollment } from '@/types/parent';

defineProps<{
    enrollment: ParentEnrollment;
}>();

defineEmits<{
    openScreening: [];
}>();
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <!-- 1. Registration Status -->
        <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                    Registration Status
                </span>
                <CheckCircle2 class="h-4 w-4 text-[#0EA5A4]" />
            </div>
            <div class="mt-3">
                <span
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    {{ enrollment.registration_status }}
                </span>
            </div>
            <p class="mt-2.5 text-xs text-[#475569]">
                Enrolled in {{ enrollment.workshop.title }}
            </p>
        </div>

        <!-- 2. Screening Form -->
        <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                    Screening Form
                </span>
                <ClipboardList class="h-4 w-4 text-[#0EA5A4]" />
            </div>

            <div class="mt-3">
                <span
                    v-if="enrollment.is_recorded_seminar"
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    Not Required
                </span>
                <span
                    v-else-if="enrollment.screening_status === 'required'"
                    class="inline-flex items-center rounded-full bg-[#FDF2F7] px-3 py-1 text-xs font-semibold text-[#E93578]"
                >
                    Required
                </span>
                <span
                    v-else-if="enrollment.screening_status === 'under_review'"
                    class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"
                >
                    Under Review
                </span>
                <span
                    v-else
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    Completed
                </span>
            </div>

            <p
                v-if="enrollment.is_recorded_seminar"
                class="mt-2.5 text-xs text-[#475569]"
            >
                Instant access granted upon payment.
            </p>
            <button
                v-else-if="enrollment.screening_status === 'required'"
                type="button"
                class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                @click="$emit('openScreening')"
            >
                <span>Complete Screening Form</span>
                <ArrowRight class="h-3.5 w-3.5" />
            </button>
            <p
                v-else-if="enrollment.screening_status === 'under_review'"
                class="mt-2.5 text-xs leading-relaxed text-[#475569]"
            >
                Thank you for completing the screening form! We'll review your responses and assign you to a group soon.
            </p>
            <p v-else class="mt-2.5 text-xs text-[#475569]">
                Submitted {{ enrollment.screening_submitted_at }}
            </p>
        </div>

        <!-- 3. Your Assigned Group -->
        <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                    {{ enrollment.is_recorded_seminar ? 'Access Type' : 'Your Assigned Group' }}
                </span>
                <Users class="h-4 w-4 text-[#0EA5A4]" />
            </div>

            <div v-if="enrollment.is_recorded_seminar" class="mt-3">
                <span
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    Self-Paced Access
                </span>
                <p class="mt-2.5 text-xs text-[#475569]">
                    No cohort group required for recorded seminars.
                </p>
            </div>
            <div v-else-if="enrollment.assigned_group" class="mt-3">
                <span
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    {{ enrollment.assigned_group.name }}
                </span>
                <p class="mt-2.5 text-xs text-[#475569]">
                    Assigned {{ enrollment.assigned_group.assigned_at }}
                </p>
            </div>
            <div v-else class="mt-3">
                <p class="text-sm font-medium text-[#64748B]">Not yet assigned</p>
                <p class="mt-1.5 text-xs text-[#64748B]">
                    Cohort details appear after Teacher Jacq reviews your screening.
                </p>
            </div>
        </div>

        <!-- 4. Recording Access -->
        <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                    Recording Access
                </span>
                <PlayCircle v-if="enrollment.recording_access" class="h-4 w-4 text-[#0EA5A4]" />
                <Clock v-else class="h-4 w-4 text-[#94A3B8]" />
            </div>

            <div v-if="enrollment.recording_access" class="mt-3">
                <span
                    class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                    :class="
                        enrollment.recording_access.is_active
                            ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                            : 'bg-slate-100 text-slate-700'
                    "
                >
                    {{ enrollment.recording_access.duration_label }}
                </span>
                <p class="mt-2.5 text-xs text-[#475569]">
                    Valid until {{ enrollment.recording_access.expires_at }}
                </p>
            </div>
            <div v-else class="mt-3">
                <p class="text-sm font-medium text-[#64748B]">Not yet available</p>
                <p class="mt-1.5 text-xs text-[#64748B]">
                    Activates upon group assignment.
                </p>
            </div>
        </div>
    </div>
</template>
