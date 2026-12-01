<script setup lang="ts">
import { Calendar, Clock, ExternalLink, PlayCircle, Video } from '@lucide/vue';
import { join } from '@/routes/sessions';
import type { WorkshopSessionItem } from '@/types/parent';

defineProps<{
    session: WorkshopSessionItem;
}>();
</script>

<template>
    <div
        class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs sm:flex-row sm:items-center"
    >
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="
                        session.status === 'live'
                            ? 'bg-emerald-100 text-emerald-800'
                            : session.status === 'upcoming'
                              ? 'bg-[#E7F1EE] text-[#2F6F65]'
                              : 'bg-stone-100 text-stone-700'
                    "
                >
                    {{
                        session.status === 'live'
                            ? 'Live / Join Open'
                            : session.status === 'upcoming'
                              ? 'Upcoming'
                              : 'Completed'
                    }}
                </span>
                <span class="text-xs font-medium text-[#6B7B76]">
                    {{ session.day_label }} · {{ session.date_label }}
                </span>
            </div>

            <h3 class="text-base font-semibold text-[#1F2D2B]">
                {{ session.title }}
            </h3>

            <div class="flex flex-wrap items-center gap-4 text-xs text-[#52635E]">
                <span class="inline-flex items-center gap-1.5">
                    <Clock class="h-3.5 w-3.5 text-[#2F6F65]" />
                    {{ session.time_label }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <Calendar class="h-3.5 w-3.5 text-[#2F6F65]" />
                    Philippine Time
                </span>
            </div>
        </div>

        <div class="flex flex-col items-start gap-2 sm:items-end">
            <a
                v-if="session.can_join"
                :href="join.url(session.id)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 rounded-full bg-[#D96B43] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#C35A34]"
            >
                <Video class="h-4 w-4" />
                <span>Join Now</span>
                <ExternalLink class="h-3.5 w-3.5" />
            </a>

            <a
                v-else-if="session.status === 'completed' && session.recording_available && session.recording_url"
                :href="session.recording_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 rounded-full bg-[#2F6F65] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#24584F]"
            >
                <PlayCircle class="h-4 w-4" />
                <span>Watch Recording</span>
            </a>

            <button
                v-else
                type="button"
                disabled
                class="inline-flex cursor-not-allowed items-center gap-2 rounded-full border border-[#E2DBD0] bg-[#F7F3EA] px-4 py-2 text-xs font-semibold text-[#7A8884]"
            >
                <Video class="h-4 w-4" />
                <span>Join Now</span>
            </button>

            <p v-if="!session.can_join && session.status !== 'completed'" class="text-[11px] text-[#6B7B76]">
                Opens {{ session.join_opens_at_label }}
            </p>
            <p
                v-else-if="session.status === 'completed' && !session.recording_available"
                class="text-[11px] text-[#6B7B76]"
            >
                Available within 24 hours after the live session
            </p>
        </div>
    </div>
</template>
