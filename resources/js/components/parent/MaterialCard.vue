<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Bookmark, Download, ExternalLink, FileText, Link2, Lock, PlayCircle } from '@lucide/vue';
import { ref } from 'vue';
import VideoPlayerDialog from '@/components/VideoPlayerDialog.vue';
import { toggleSave } from '@/routes/resources';
import type { LearningMaterialItem } from '@/types/parent';

const props = defineProps<{
    material: LearningMaterialItem;
}>();

const playerOpen = ref(false);
const bookmarkForm = useForm({});

function onToggleSave(): void {
    bookmarkForm.post(toggleSave.url(props.material.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div
        class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E8E2D6] bg-white p-5 shadow-xs"
        :class="{ 'opacity-75': material.is_locked }"
    >
        <div>
            <div class="flex items-start justify-between gap-3">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#E7F1EE] px-2.5 py-1 text-[11px] font-semibold text-[#2F6F65]"
                >
                    <PlayCircle v-if="material.type === 'recording'" class="h-3.5 w-3.5" />
                    <FileText v-else-if="material.type === 'handout'" class="h-3.5 w-3.5" />
                    <Link2 v-else class="h-3.5 w-3.5" />
                    {{
                        material.type === 'recording'
                            ? 'Session Recording'
                            : material.type === 'handout'
                              ? 'Handout'
                              : 'Additional Resource'
                    }}
                </span>

                <button
                    v-if="!material.is_locked"
                    type="button"
                    :disabled="bookmarkForm.processing"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-medium transition"
                    :class="
                        material.is_saved
                            ? 'border-[#D96B43] bg-[#FDF3EE] text-[#B8522E]'
                            : 'border-[#E2DBD0] bg-white text-[#52635E] hover:border-[#2F6F65]'
                    "
                    :aria-label="material.is_saved ? 'Remove bookmark' : 'Save resource'"
                    @click="onToggleSave"
                >
                    <Bookmark class="h-3.5 w-3.5" :class="{ 'fill-current': material.is_saved }" />
                    <span>{{ material.is_saved ? 'Saved' : 'Save' }}</span>
                </button>
            </div>

            <h4 class="mt-3 text-base font-semibold text-[#1F2D2B]">
                {{ material.title }}
            </h4>
            <p v-if="material.description" class="mt-1.5 text-xs leading-relaxed text-[#52635E]">
                {{ material.description }}
            </p>
        </div>

        <div class="border-t border-[#F0EBE1] pt-3">
            <div v-if="material.is_locked" class="flex items-center gap-2 text-xs font-medium text-[#7A8884]">
                <Lock class="h-3.5 w-3.5" />
                <span>{{ material.lock_reason ?? 'Locked' }}</span>
            </div>

            <div v-else class="flex flex-wrap items-center gap-3">
                <button
                    v-if="material.is_video && material.stream_url"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#2F6F65] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#24584F]"
                    @click="playerOpen = true"
                >
                    <PlayCircle class="h-3.5 w-3.5" />
                    <span>Watch Video</span>
                </button>

                <a
                    v-if="material.download_url"
                    :href="material.download_url"
                    class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold transition"
                    :class="
                        material.is_video && material.stream_url
                            ? 'border border-[#C9D8D3] bg-[#E7F1EE]/60 text-[#2F6F65] hover:bg-[#E7F1EE]'
                            : 'bg-[#2F6F65] text-white hover:bg-[#24584F]'
                    "
                >
                    <Download class="h-3.5 w-3.5" />
                    <span>Download File</span>
                </a>

                <a
                    v-if="material.external_url"
                    :href="material.external_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-full border border-[#C9D8D3] bg-[#E7F1EE]/60 px-4 py-2 text-xs font-semibold text-[#2F6F65] transition hover:bg-[#E7F1EE]"
                >
                    <span>{{ material.type === 'recording' ? 'Watch Replay' : 'Open Resource' }}</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                </a>
            </div>
        </div>

        <VideoPlayerDialog
            v-if="material.is_video && material.stream_url"
            :open="playerOpen"
            :title="material.title"
            :src="material.stream_url"
            :download-url="material.download_url"
            @update:open="playerOpen = $event"
        />
    </div>
</template>
