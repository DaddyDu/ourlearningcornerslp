<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Bookmark, ExternalLink, FileText, Loader2, MoreHorizontal, Pencil, PlayCircle, Plus, Search, Trash2, UploadCloud } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import VideoPlayerDialog from '@/components/VideoPlayerDialog.vue';
import { useChunkedMaterialUpload } from '@/composables/useChunkedMaterialUpload';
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
import {
    destroy as destroyFreeResource,
    store as storeFreeResource,
    update as updateFreeResource,
    uploadChunk as freeUploadChunk,
    uploadStatus as freeUploadStatus,
} from '@/routes/admin/free-resources';
import { destroy, store, update as updateMaterial } from '@/routes/admin/materials';
import { download as downloadMaterial } from '@/routes/materials';
import type {
    AdminFreeResourceItem,
    AdminMaterialItem,
    AdminModulePermissions,
    AdminWorkshopItem,
    PaginatedData,
} from '@/types/admin';

const props = defineProps<{
    workshops: AdminWorkshopItem[];
    materials: PaginatedData<AdminMaterialItem>;
    freeResources: AdminFreeResourceItem[];
    permissions?: AdminModulePermissions;
    initialWorkshopFilter?: string;
    initialSearch?: string;
}>();

const emit = defineEmits<{
    navigate: [params: Record<string, string | number | null>];
}>();

const form = useForm<{
    workshop_id: number;
    workshop_group_id: number | '';
    type: 'handout' | 'resource_link' | 'recording';
    title: string;
    description: string;
    file: File | null;
    external_url: string;
    is_published: boolean;
}>({
    workshop_id: props.workshops[0]?.id ?? 0,
    workshop_group_id: '',
    type: 'handout',
    title: '',
    description: '',
    file: null,
    external_url: '',
    is_published: true,
});

const createModalOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const workshopFilter = ref<string>(props.initialWorkshopFilter ?? 'all');
const searchQuery = ref<string>(props.initialSearch ?? '');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        emit('navigate', {
            material_search: value.trim(),
            materials_page: 1,
        });
    }, 250);
});

watch(workshopFilter, (value) => {
    emit('navigate', {
        material_workshop: value,
        materials_page: 1,
    });
});

const selectedWorkshopGroups = computed(
    () => props.workshops.find((w) => w.id === form.workshop_id)?.groups ?? [],
);

watch(
    () => form.workshop_id,
    () => {
        form.workshop_group_id = '';
        form.clearErrors();
    },
);

function openCreateModal(): void {
    form.clearErrors();
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
    createModalOpen.value = true;
}

function onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
}

const { activeUpload, isUploading: isChunkUploading, saveAndUpload } = useChunkedMaterialUpload();

function submit(): void {
    if (form.file) {
        const selectedFile = form.file;
        form.clearErrors();
        void saveAndUpload({
            endpoint: store.url(),
            method: 'POST',
            title: form.title || selectedFile.name,
            metadata: {
                workshop_id: form.workshop_id,
                workshop_group_id: form.workshop_group_id === '' ? null : form.workshop_group_id,
                type: form.type,
                title: form.title,
                description: form.description,
                external_url: form.external_url,
                is_published: form.is_published,
            },
            file: selectedFile,
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    form.setError(key as keyof typeof form.errors, msg);
                }
            },
            onMetadataSaved: () => {
                form.reset('title', 'description', 'file', 'external_url');
                if (fileInputRef.value) {
                    fileInputRef.value.value = '';
                }
                createModalOpen.value = false;
                router.reload({ only: ['materials', 'session_overview'] });
            },
        });
        return;
    }

    form.post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'description', 'file', 'external_url');
            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
            createModalOpen.value = false;
        },
    });
}

const playingMaterial = ref<AdminMaterialItem | null>(null);

function isVideoFile(filePath: string | null): boolean {
    if (!filePath) {
        return false;
    }

    return /\.(mp4|webm|mov|m4v|ogg|ogv)$/i.test(filePath);
}

const deleteForm = useForm({});
const deletingMaterial = ref<AdminMaterialItem | null>(null);

function confirmDeleteMaterial(): void {
    if (!deletingMaterial.value) {
        return;
    }

    deleteForm.delete(destroy.url(deletingMaterial.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingMaterial.value = null;
        },
    });
}

const editingMaterial = ref<AdminMaterialItem | null>(null);
const editFileInputRef = ref<HTMLInputElement | null>(null);

const editForm = useForm<{
    workshop_group_id: number | '';
    type: 'handout' | 'resource_link' | 'recording';
    title: string;
    description: string;
    file: File | null;
    external_url: string;
    is_published: boolean;
}>({
    workshop_group_id: '',
    type: 'handout',
    title: '',
    description: '',
    file: null,
    external_url: '',
    is_published: true,
});

const editingWorkshopGroups = computed(
    () => props.workshops.find((w) => w.id === editingMaterial.value?.workshop_id)?.groups ?? [],
);

function openEditModal(item: AdminMaterialItem): void {
    editingMaterial.value = item;
    editForm.workshop_group_id = item.workshop_group_id ?? '';
    editForm.type = item.type;
    editForm.title = item.title;
    editForm.description = item.description ?? '';
    editForm.file = null;
    editForm.external_url = item.external_url ?? '';
    editForm.is_published = item.is_published;
    editForm.clearErrors();

    if (editFileInputRef.value) {
        editFileInputRef.value.value = '';
    }
}

function onEditFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    editForm.file = input.files?.[0] ?? null;
}

function submitEdit(): void {
    if (!editingMaterial.value) {
        return;
    }

    const materialId = editingMaterial.value.id;

    if (editForm.file) {
        const selectedFile = editForm.file;
        editForm.clearErrors();
        void saveAndUpload({
            endpoint: updateMaterial.url(materialId),
            method: 'PUT',
            title: editForm.title || selectedFile.name,
            metadata: {
                workshop_group_id: editForm.workshop_group_id === '' ? null : editForm.workshop_group_id,
                type: editForm.type,
                title: editForm.title,
                description: editForm.description,
                external_url: editForm.external_url,
                is_published: editForm.is_published,
            },
            file: selectedFile,
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    editForm.setError(key as keyof typeof editForm.errors, msg);
                }
            },
            onMetadataSaved: () => {
                editingMaterial.value = null;
                router.reload({ only: ['materials', 'session_overview'] });
            },
        });
        return;
    }

    editForm
        .transform((data) => ({
            ...data,
            _method: 'put',
        }))
        .post(updateMaterial.url(materialId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editingMaterial.value = null;
            },
        });
}

// --- Free Resources (Public — No Login Required) ---
type FreeResourceType = 'free_seminar' | 'free_printable' | 'professional_support';

const freeTypeFilter = ref<'all' | FreeResourceType>('all');
const filteredFreeResources = computed(() =>
    freeTypeFilter.value === 'all'
        ? props.freeResources
        : props.freeResources.filter((r) => r.type === freeTypeFilter.value),
);

function freeTypeLabel(type: FreeResourceType): string {
    if (type === 'free_seminar') {
        return 'Free Seminar (Video)';
    }
    if (type === 'free_printable') {
        return 'Free Printable (Handout)';
    }

    return 'Find Professional Support';
}

const createFreeOpen = ref(false);
const freeFileInputRef = ref<HTMLInputElement | null>(null);

const freeForm = useForm<{
    type: FreeResourceType;
    title: string;
    description: string;
    file: File | null;
    external_url: string;
    button_label: string;
    is_published: boolean;
    sort_order: number;
}>({
    type: 'free_seminar',
    title: '',
    description: '',
    file: null,
    external_url: '',
    button_label: '',
    is_published: true,
    sort_order: 1,
});

function openCreateFreeResource(): void {
    freeForm.reset();
    freeForm.type = 'free_seminar';
    freeForm.is_published = true;
    freeForm.sort_order = props.freeResources.length + 1;
    freeForm.clearErrors();
    if (freeFileInputRef.value) {
        freeFileInputRef.value.value = '';
    }
    createFreeOpen.value = true;
}

function onFreeFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    freeForm.file = input.files?.[0] ?? null;
}

function submitCreateFreeResource(): void {
    if (freeForm.file) {
        const selectedFile = freeForm.file;
        freeForm.clearErrors();
        void saveAndUpload({
            endpoint: storeFreeResource.url(),
            method: 'POST',
            title: freeForm.title || selectedFile.name,
            metadata: {
                type: freeForm.type,
                title: freeForm.title,
                description: freeForm.description,
                external_url: freeForm.external_url,
                button_label: freeForm.button_label,
                is_published: freeForm.is_published,
                sort_order: freeForm.sort_order,
            },
            file: selectedFile,
            chunkUrl: (id) => freeUploadChunk.url(id),
            statusUrl: (id) => freeUploadStatus.url(id),
            reloadOnly: ['free_resources'],
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    freeForm.setError(key as keyof typeof freeForm.errors, msg);
                }
            },
            onMetadataSaved: () => {
                freeForm.reset('title', 'description', 'file', 'external_url', 'button_label');
                if (freeFileInputRef.value) {
                    freeFileInputRef.value.value = '';
                }
                createFreeOpen.value = false;
                router.reload({ only: ['free_resources'] });
            },
        });
        return;
    }

    freeForm.post(storeFreeResource.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createFreeOpen.value = false;
        },
    });
}

const editingFreeResource = ref<AdminFreeResourceItem | null>(null);
const editFreeFileInputRef = ref<HTMLInputElement | null>(null);

const editFreeForm = useForm<{
    type: FreeResourceType;
    title: string;
    description: string;
    file: File | null;
    external_url: string;
    button_label: string;
    is_published: boolean;
    sort_order: number;
}>({
    type: 'free_seminar',
    title: '',
    description: '',
    file: null,
    external_url: '',
    button_label: '',
    is_published: true,
    sort_order: 1,
});

function openEditFreeResource(item: AdminFreeResourceItem): void {
    editingFreeResource.value = item;
    editFreeForm.type = item.type;
    editFreeForm.title = item.title;
    editFreeForm.description = item.description ?? '';
    editFreeForm.file = null;
    editFreeForm.external_url = item.external_url ?? '';
    editFreeForm.button_label = item.button_label ?? '';
    editFreeForm.is_published = item.is_published;
    editFreeForm.sort_order = item.sort_order;
    editFreeForm.clearErrors();
    if (editFreeFileInputRef.value) {
        editFreeFileInputRef.value.value = '';
    }
}

function onEditFreeFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    editFreeForm.file = input.files?.[0] ?? null;
}

function submitEditFreeResource(): void {
    if (!editingFreeResource.value) {
        return;
    }

    const freeId = editingFreeResource.value.id;

    if (editFreeForm.file) {
        const selectedFile = editFreeForm.file;
        editFreeForm.clearErrors();
        void saveAndUpload({
            endpoint: updateFreeResource.url(freeId),
            method: 'PUT',
            title: editFreeForm.title || selectedFile.name,
            metadata: {
                type: editFreeForm.type,
                title: editFreeForm.title,
                description: editFreeForm.description,
                external_url: editFreeForm.external_url,
                button_label: editFreeForm.button_label,
                is_published: editFreeForm.is_published,
                sort_order: editFreeForm.sort_order,
            },
            file: selectedFile,
            chunkUrl: (id) => freeUploadChunk.url(id),
            statusUrl: (id) => freeUploadStatus.url(id),
            reloadOnly: ['free_resources'],
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    editFreeForm.setError(key as keyof typeof editFreeForm.errors, msg);
                }
            },
            onMetadataSaved: () => {
                editingFreeResource.value = null;
                router.reload({ only: ['free_resources'] });
            },
        });
        return;
    }

    editFreeForm
        .transform((data) => ({
            ...data,
            _method: 'put',
        }))
        .post(updateFreeResource.url(freeId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editingFreeResource.value = null;
            },
        });
}

const deleteFreeForm = useForm({});
const deletingFreeResource = ref<AdminFreeResourceItem | null>(null);

function confirmDeleteFreeResource(): void {
    if (!deletingFreeResource.value) {
        return;
    }

    deleteFreeForm.delete(destroyFreeResource.url(deletingFreeResource.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingFreeResource.value = null;
        },
    });
}

const playingFreeResource = ref<AdminFreeResourceItem | null>(null);
</script>

<template>
    <div class="space-y-6">
        <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Materials &amp; Recordings</h2>
                    <p class="text-xs text-[#475569]">
                        Manage handouts, resource links, and session recordings across workshops.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search materials..."
                            class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                    </div>
                    <select
                        v-model="workshopFilter"
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    >
                        <option value="all">All Workshops</option>
                        <option v-for="w in workshops" :key="w.id" :value="String(w.id)">
                            {{ w.title }}
                        </option>
                    </select>
                    <button
                        v-if="permissions?.write !== false"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                        @click="openCreateModal"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Add Material</span>
                    </button>
                </div>
            </div>

            <!-- Background Upload Progress Banner -->
            <div
                v-if="activeUpload"
                class="border-b border-[#BCE8E8] bg-[#E6F7F7]/70 px-6 py-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#0EA5A4] shadow-2xs">
                            <Loader2 v-if="activeUpload.phase !== 'done' && activeUpload.phase !== 'error'" class="h-4 w-4 animate-spin" />
                            <UploadCloud v-else class="h-4 w-4" />
                        </span>
                        <div>
                            <p class="text-xs font-bold text-[#1A3668]">
                                {{ activeUpload.title }}
                            </p>
                            <p class="text-xs" :class="activeUpload.phase === 'error' ? 'text-rose-600' : 'text-[#0EA5A4]'">
                                {{ activeUpload.message }}
                            </p>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-[#1A3668]">
                        {{ activeUpload.progress }}%
                    </span>
                </div>
                <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-white">
                    <div
                        class="h-full rounded-full transition-all duration-300"
                        :class="activeUpload.phase === 'error' ? 'bg-rose-500' : 'bg-[#0EA5A4]'"
                        :style="{ width: `${activeUpload.progress}%` }"
                    />
                </div>
            </div>

            <div v-if="materials.data.length > 0" class="divide-y divide-[#E2ECF4]">
                <div
                    v-for="item in materials.data"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm transition hover:bg-[#F4F8FB]/60"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate font-semibold text-[#1A3668]">{{ item.title }}</p>
                            <span
                                v-if="item.upload_status === 'uploading' || item.upload_status === 'processing'"
                                class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"
                            >
                                <Loader2 class="h-3 w-3 animate-spin" />
                                {{ item.upload_status === 'uploading' ? 'Uploading...' : 'Saving to storage...' }}
                            </span>
                            <span
                                v-else-if="item.upload_status === 'failed'"
                                class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700"
                            >
                                Upload Failed
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-[#475569]">
                            {{ item.workshop_title }} · {{ item.group_name }} · {{ item.type }} ·
                            <span :class="item.is_published ? 'text-[#0EA5A4] font-semibold' : 'text-amber-700'">
                                {{ item.is_published ? 'Published' : 'Draft' }}
                            </span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span class="hidden items-center gap-1 text-xs font-medium text-[#475569] sm:inline-flex">
                            <Bookmark class="h-3.5 w-3.5 text-[#E93578]" />
                            {{ item.saved_count }}
                        </span>
                        <button
                            v-if="item.file_path && isVideoFile(item.file_path)"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                            @click="playingMaterial = item"
                        >
                            <PlayCircle class="h-3.5 w-3.5" />
                            <span>Play Video</span>
                        </button>
                        <a
                            v-else-if="item.file_path"
                            :href="downloadMaterial.url(item.id, { query: { inline: 1 } })"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                        >
                            <FileText class="h-3.5 w-3.5" />
                            <span>View File</span>
                        </a>
                        <a
                            v-else-if="item.external_url"
                            :href="item.external_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                        >
                            <ExternalLink class="h-3.5 w-3.5" />
                            <span>Open Link</span>
                        </a>

                        <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false || (item.file_path && item.external_url)">
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                    aria-label="Material actions"
                                >
                                    <MoreHorizontal class="h-4 w-4" />
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-40">
                                <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditModal(item)">
                                    <Pencil class="mr-2 h-3.5 w-3.5" />
                                    Edit Material
                                </DropdownMenuItem>
                                <DropdownMenuItem v-if="item.file_path && item.external_url" as-child>
                                    <a :href="item.external_url" target="_blank" rel="noopener noreferrer">
                                        <ExternalLink class="mr-2 h-3.5 w-3.5" />
                                        Open Link
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator v-if="permissions?.delete !== false" />
                                <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingMaterial = item">
                                    <Trash2 class="mr-2 h-3.5 w-3.5" />
                                    Delete
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </div>
            <p v-else class="px-6 py-10 text-center text-xs text-[#64748B]">
                No materials or recordings found for this filter.
            </p>

            <AdminPagination
                :current-page="materials.current_page"
                :last-page="materials.last_page"
                :from="materials.from"
                :to="materials.to"
                :total="materials.total"
                item-label="materials"
                @change="emit('navigate', { materials_page: $event })"
            />
        </div>

        <!-- Add Material Dialog -->
        <Dialog :open="createModalOpen" @update:open="createModalOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Upload Material or Recording</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Attach a handout, resource link, or recording to a workshop.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Workshop</label>
                            <select
                                v-model.number="form.workshop_id"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option v-for="w in workshops" :key="w.id" :value="w.id">{{ w.title }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Visibility</label>
                            <select
                                v-model="form.workshop_group_id"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="">All Groups</option>
                                <option v-for="g in selectedWorkshopGroups" :key="g.id" :value="g.id">
                                    {{ g.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.workshop_group_id" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Material Type</label>
                            <select
                                v-model="form.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="handout">Handout (PDF / File)</option>
                                <option value="resource_link">Additional Resource Link</option>
                                <option value="recording">Session Recording</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.type" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="form.errors.title" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <input
                            v-model="form.description"
                            type="text"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Private File (Optional)</label>
                        <input
                            ref="fileInputRef"
                            type="file"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onFileChange"
                        />
                        <InputError class="mt-1" :message="form.errors.file" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL (Optional)</label>
                        <input
                            v-model="form.external_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="form.errors.external_url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="form.is_published" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Publish immediately</span>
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
                            :disabled="form.processing || isChunkUploading"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ form.processing || isChunkUploading ? 'Saving...' : 'Save Material' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog :open="editingMaterial !== null" @update:open="(open) => !open && (editingMaterial = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Material</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ editingMaterial?.workshop_title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Visibility</label>
                            <select
                                v-model="editForm.workshop_group_id"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="">All Groups</option>
                                <option v-for="g in editingWorkshopGroups" :key="g.id" :value="g.id">
                                    {{ g.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="editForm.errors.workshop_group_id" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Material Type</label>
                            <select
                                v-model="editForm.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="handout">Handout (PDF / File)</option>
                                <option value="resource_link">Additional Resource Link</option>
                                <option value="recording">Session Recording</option>
                            </select>
                            <InputError class="mt-1" :message="editForm.errors.type" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="editForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.title" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <input
                            v-model="editForm.description"
                            type="text"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.description" />
                    </div>

                    <div v-if="editingMaterial?.file_path" class="flex items-center justify-between rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs">
                        <span class="truncate text-[#475569]">Current attachment uploaded</span>
                        <a
                            :href="downloadMaterial.url(editingMaterial.id, { query: { inline: 1 } })"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-semibold text-[#0EA5A4] hover:underline"
                        >
                            <FileText class="h-3.5 w-3.5" />
                            <span>View Attachment</span>
                        </a>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Replace File (Optional)</label>
                        <input
                            ref="editFileInputRef"
                            type="file"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onEditFileChange"
                        />
                        <InputError class="mt-1" :message="editForm.errors.file" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL (Optional)</label>
                        <input
                            v-model="editForm.external_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editForm.errors.external_url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="editForm.is_published" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Published</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingMaterial = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing || isChunkUploading"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editForm.processing || isChunkUploading ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingMaterial !== null"
            title="Delete Material"
            :description="`Are you sure you want to delete &quot;${deletingMaterial?.title ?? ''}&quot;? This action cannot be undone.`"
            :processing="deleteForm.processing"
            @update:open="(open) => !open && (deletingMaterial = null)"
            @confirm="confirmDeleteMaterial"
        />

        <VideoPlayerDialog
            :open="playingMaterial !== null"
            :title="playingMaterial?.title ?? 'Video Player'"
            :src="playingMaterial ? downloadMaterial.url(playingMaterial.id, { query: { inline: 1 } }) : null"
            :download-url="playingMaterial ? downloadMaterial.url(playingMaterial.id) : null"
            @update:open="(open) => !open && (playingMaterial = null)"
        />

        <!-- Free Resources (Public — No Login Required) -->
        <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
                <div>
                    <span class="inline-flex items-center rounded-full bg-[#E6F7F7] px-2.5 py-0.5 text-[11px] font-semibold text-[#0EA5A4]">
                        Public Page · /free-resources
                    </span>
                    <h2 class="mt-1 text-lg font-bold text-[#1A3668]">Free Resources</h2>
                    <p class="text-xs text-[#475569]">
                        Manage Free Seminars (videos), Free Printables (downloadable handouts), and Find Professional Support links accessible without logging in.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="freeTypeFilter"
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    >
                        <option value="all">All Free Resource Types</option>
                        <option value="free_seminar">Free Seminars (Videos)</option>
                        <option value="free_printable">Free Printables (Handouts)</option>
                        <option value="professional_support">Find Professional Support (Links)</option>
                    </select>
                    <button
                        v-if="permissions?.write !== false"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                        @click="openCreateFreeResource"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Add Free Resource</span>
                    </button>
                </div>
            </div>

            <div v-if="filteredFreeResources.length > 0" class="divide-y divide-[#E2ECF4]">
                <div
                    v-for="item in filteredFreeResources"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm transition hover:bg-[#F4F8FB]/60"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate font-semibold text-[#1A3668]">{{ item.title }}</p>
                            <span
                                v-if="item.upload_status === 'uploading' || item.upload_status === 'processing'"
                                class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"
                            >
                                <Loader2 class="h-3 w-3 animate-spin" />
                                {{ item.upload_status === 'uploading' ? 'Uploading...' : 'Saving to storage...' }}
                            </span>
                            <span
                                v-else-if="item.upload_status === 'failed'"
                                class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700"
                            >
                                Upload Failed
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-[#475569]">
                            {{ freeTypeLabel(item.type) }} ·
                            <span :class="item.is_published ? 'font-semibold text-[#0EA5A4]' : 'text-amber-700'">
                                {{ item.is_published ? 'Published' : 'Draft' }}
                            </span>
                            <span v-if="item.description"> · {{ item.description }}</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button
                            v-if="item.type === 'free_seminar' && item.stream_url"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                            @click="playingFreeResource = item"
                        >
                            <PlayCircle class="h-3.5 w-3.5" />
                            <span>Play Video</span>
                        </button>
                        <a
                            v-else-if="item.type === 'free_printable' && item.download_url"
                            :href="item.download_url"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                        >
                            <FileText class="h-3.5 w-3.5" />
                            <span>Download</span>
                        </a>
                        <a
                            v-else-if="item.external_url"
                            :href="item.external_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                        >
                            <ExternalLink class="h-3.5 w-3.5" />
                            <span>Open Link</span>
                        </a>

                        <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false">
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                    aria-label="Free resource actions"
                                >
                                    <MoreHorizontal class="h-4 w-4" />
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-40">
                                <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditFreeResource(item)">
                                    <Pencil class="mr-2 h-3.5 w-3.5" />
                                    Edit Resource
                                </DropdownMenuItem>
                                <DropdownMenuSeparator v-if="permissions?.delete !== false" />
                                <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingFreeResource = item">
                                    <Trash2 class="mr-2 h-3.5 w-3.5" />
                                    Delete
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </div>
            <p v-else class="px-6 py-10 text-center text-xs text-[#64748B]">
                No free resources added yet. Click "Add Free Resource" to publish videos, printables, or professional directories.
            </p>
        </div>

        <!-- Add Free Resource Dialog -->
        <Dialog :open="createFreeOpen" @update:open="createFreeOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Free Resource</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Published items appear on the public Free Resources page without requiring login.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreateFreeResource">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Resource Type</label>
                            <select
                                v-model="freeForm.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="free_seminar">Free Seminar (Video)</option>
                                <option value="free_printable">Free Printable (Handout)</option>
                                <option value="professional_support">Find Professional Support (External Link)</option>
                            </select>
                            <InputError class="mt-1" :message="freeForm.errors.type" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="freeForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="freeForm.errors.sort_order" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="freeForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="freeForm.errors.title" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <textarea
                            v-model="freeForm.description"
                            rows="2"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="freeForm.errors.description" />
                    </div>

                    <div v-if="freeForm.type === 'free_seminar' || freeForm.type === 'free_printable'">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                            {{ freeForm.type === 'free_seminar' ? 'Upload Video File' : 'Upload Handout File (PDF / Image / Doc)' }}
                        </label>
                        <input
                            ref="freeFileInputRef"
                            type="file"
                            required
                            :accept="freeForm.type === 'free_seminar' ? 'video/*' : undefined"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onFreeFileChange"
                        />
                        <InputError class="mt-1" :message="freeForm.errors.file" />
                    </div>

                    <div v-if="freeForm.type === 'professional_support'" class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL</label>
                            <input
                                v-model="freeForm.external_url"
                                type="url"
                                required
                                placeholder="https://..."
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="freeForm.errors.external_url" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Button Label (Optional)</label>
                            <input
                                v-model="freeForm.button_label"
                                type="text"
                                placeholder="View Directory"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="freeForm.errors.button_label" />
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="freeForm.is_published" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Publish immediately</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createFreeOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="freeForm.processing || isChunkUploading"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ freeForm.processing || isChunkUploading ? 'Saving...' : 'Save Free Resource' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Free Resource Dialog -->
        <Dialog :open="editingFreeResource !== null" @update:open="(open) => !open && (editingFreeResource = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Free Resource</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ freeTypeLabel(editFreeForm.type) }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEditFreeResource">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Resource Type</label>
                            <select
                                v-model="editFreeForm.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="free_seminar">Free Seminar (Video)</option>
                                <option value="free_printable">Free Printable (Handout)</option>
                                <option value="professional_support">Find Professional Support (External Link)</option>
                            </select>
                            <InputError class="mt-1" :message="editFreeForm.errors.type" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="editFreeForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editFreeForm.errors.sort_order" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="editFreeForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editFreeForm.errors.title" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <textarea
                            v-model="editFreeForm.description"
                            rows="2"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editFreeForm.errors.description" />
                    </div>

                    <div v-if="editFreeForm.type === 'free_seminar' || editFreeForm.type === 'free_printable'">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                            Replace File (Optional)
                        </label>
                        <input
                            ref="editFreeFileInputRef"
                            type="file"
                            :accept="editFreeForm.type === 'free_seminar' ? 'video/*' : undefined"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onEditFreeFileChange"
                        />
                        <InputError class="mt-1" :message="editFreeForm.errors.file" />
                    </div>

                    <div v-if="editFreeForm.type === 'professional_support'" class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL</label>
                            <input
                                v-model="editFreeForm.external_url"
                                type="url"
                                required
                                placeholder="https://..."
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editFreeForm.errors.external_url" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Button Label (Optional)</label>
                            <input
                                v-model="editFreeForm.button_label"
                                type="text"
                                placeholder="View Directory"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editFreeForm.errors.button_label" />
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="editFreeForm.is_published" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Published</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingFreeResource = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editFreeForm.processing || isChunkUploading"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editFreeForm.processing || isChunkUploading ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingFreeResource !== null"
            title="Delete Free Resource"
            :description="`Are you sure you want to delete &quot;${deletingFreeResource?.title ?? ''}&quot;? This action cannot be undone.`"
            :processing="deleteFreeForm.processing"
            @update:open="(open) => !open && (deletingFreeResource = null)"
            @confirm="confirmDeleteFreeResource"
        />

        <VideoPlayerDialog
            :open="playingFreeResource !== null"
            :title="playingFreeResource?.title ?? 'Free Seminar'"
            :src="playingFreeResource?.stream_url ?? null"
            :download-url="playingFreeResource?.download_url ?? null"
            @update:open="(open) => !open && (playingFreeResource = null)"
        />
    </div>
</template>
