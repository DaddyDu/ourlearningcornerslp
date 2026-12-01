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
        <div class="rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                    Registration Status
                </span>
                <CheckCircle2 class="h-4 w-4 text-[#2F6F65]" />
            </div>
            <div class="mt-3">
                <span
                    class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800"
                >
                    {{ enrollment.registration_status }}
                </span>
            </div>
            <p class="mt-2.5 text-xs text-[#52635E]">
                Enrolled in {{ enrollment.workshop.title }}
            </p>
        </div>

        <!-- 2. Screening Form -->
        <div class="rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                    Screening Form
                </span>
                <ClipboardList class="h-4 w-4 text-[#2F6F65]" />
            </div>

            <div class="mt-3">
                <span
                    v-if="enrollment.screening_status === 'required'"
                    class="inline-flex items-center rounded-full bg-pink-100 px-3 py-1 text-xs font-semibold text-pink-800"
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
                    class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800"
                >
                    Completed
                </span>
            </div>

            <button
                v-if="enrollment.screening_status === 'required'"
                type="button"
                class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#D96B43] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#C35A34]"
                @click="$emit('openScreening')"
            >
                <span>Complete Screening Form</span>
                <ArrowRight class="h-3.5 w-3.5" />
            </button>
            <p
                v-else-if="enrollment.screening_status === 'under_review'"
                class="mt-2.5 text-xs leading-relaxed text-[#52635E]"
            >
                Thank you for completing the screening form! We'll review your responses and assign you to a group soon.
            </p>
            <p v-else class="mt-2.5 text-xs text-[#52635E]">
                Submitted {{ enrollment.screening_submitted_at }}
            </p>
        </div>

        <!-- 3. Your Assigned Group -->
        <div class="rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                    Your Assigned Group
                </span>
                <Users class="h-4 w-4 text-[#2F6F65]" />
            </div>

            <div v-if="enrollment.assigned_group" class="mt-3">
                <span
                    class="inline-flex items-center rounded-full bg-[#E7F1EE] px-3 py-1 text-xs font-semibold text-[#2F6F65]"
                >
                    {{ enrollment.assigned_group.name }}
                </span>
                <p class="mt-2.5 text-xs text-[#52635E]">
                    Assigned {{ enrollment.assigned_group.assigned_at }}
                </p>
            </div>
            <div v-else class="mt-3">
                <p class="text-sm font-medium text-[#6B7B76]">Not yet assigned</p>
                <p class="mt-1.5 text-xs text-[#6B7B76]">
                    Cohort details appear after Teacher Jacq reviews your screening.
                </p>
            </div>
        </div>

        <!-- 4. Recording Access -->
        <div class="rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                    Recording Access
                </span>
                <PlayCircle v-if="enrollment.recording_access" class="h-4 w-4 text-[#2F6F65]" />
                <Clock v-else class="h-4 w-4 text-[#8B9894]" />
            </div>

            <div v-if="enrollment.recording_access" class="mt-3">
                <span
                    class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                    :class="
                        enrollment.recording_access.is_active
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-stone-100 text-stone-700'
                    "
                >
                    {{ enrollment.recording_access.duration_label }}
                </span>
                <p class="mt-2.5 text-xs text-[#52635E]">
                    Valid until {{ enrollment.recording_access.expires_at }}
                </p>
            </div>
            <div v-else class="mt-3">
                <p class="text-sm font-medium text-[#6B7B76]">Not yet available</p>
                <p class="mt-1.5 text-xs text-[#6B7B76]">
                    Activates upon group assignment.
                </p>
            </div>
        </div>
    </div>
</template>
