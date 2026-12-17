<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    CalendarPlus,
    Copy,
    ExternalLink,
    FileText,
    FolderOpen,
    FolderPlus,
    Loader2,
    MoreHorizontal,
    Pencil,
    PlayCircle,
    Plus,
    Search,
    Tag,
    Trash2,
    UploadCloud,
    Users,
    Video,
} from '@lucide/vue';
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
import { store as storeGroup, update as updateGroup } from '@/routes/admin/groups';
import { destroy as destroyMaterial, store as storeMaterial, update as updateMaterial } from '@/routes/admin/materials';
import { destroy as destroySession, store as storeSession, update as updateSession } from '@/routes/admin/sessions';
import { destroy as destroyVariant, store as storeVariant, update as updateVariant } from '@/routes/admin/variants';
import { copyVariants, store as storeWorkshop, update as updateWorkshop } from '@/routes/admin/workshops';
import { download as downloadMaterial } from '@/routes/materials';
import type {
    AdminEnrollmentItem,
    AdminGroupItem,
    AdminMaterialItem,
    AdminModulePermissions,
    AdminSessionItem,
    AdminSessionOverview,
    AdminVariantItem,
    AdminWorkshopItem,
} from '@/types/admin';

const props = defineProps<{
    workshops: AdminWorkshopItem[];
    sessionOverview: AdminSessionOverview;
    permissions?: AdminModulePermissions;
    materialPermissions?: AdminModulePermissions;
    canInspect?: boolean;
}>();

const emit = defineEmits<{
    inspect: [enrollment: AdminEnrollmentItem];
    navigate: [params: Record<string, string | number | null>];
}>();

const selectedWorkshopId = ref<number>(props.sessionOverview.workshop_id ?? props.workshops[0]?.id ?? 0);

const activeWorkshop = computed(
    () => props.workshops.find((w) => w.id === selectedWorkshopId.value) ?? props.workshops[0] ?? null,
);

const isRecordedWorkshop = computed(
    () =>
        activeWorkshop.value !== null &&
        ['Individual Recorded Seminars', 'Recorded Seminars Bundle'].includes(activeWorkshop.value.category),
);

const selectedSessionId = ref<number | null>(
    props.sessionOverview.session_id ?? props.workshops[0]?.sessions[0]?.id ?? null,
);

const selectedSession = computed<AdminSessionItem | null>(() => {
    if (isRecordedWorkshop.value) {
        return null;
    }

    const sessions = activeWorkshop.value?.sessions ?? [];

    return sessions.find((s) => s.id === selectedSessionId.value) ?? sessions[0] ?? null;
});

function selectSession(sessionId: number): void {
    selectedSessionId.value = sessionId;
    emit('navigate', {
        workshop_id: activeWorkshop.value?.id ?? null,
        session_id: sessionId,
        session_participants_page: 1,
        session_materials_page: 1,
    });
}

const createWorkshopOpen = ref(false);
const createGroupOpen = ref(false);
const createSessionOpen = ref(false);
const sessionDetailTab = ref<'participants' | 'materials'>('participants');
const sessionSearch = ref('');

const filteredSessions = computed(() => {
    const sessions = activeWorkshop.value?.sessions ?? [];
    const q = sessionSearch.value.trim().toLowerCase();

    if (q === '') {
        return sessions;
    }

    return sessions.filter((s) =>
        `${s.session_number} ${s.title} ${s.group_name} ${s.starts_label}`.toLowerCase().includes(q),
    );
});

const workshopForm = useForm({
    title: '',
    slug: '',
    subtitle: '',
    category: 'Live Online Parent Workshop',
    description: '',
    price: 3500,
    currency: 'PHP',
    recording_access_days: 90,
    is_featured: false,
    is_active: true,
});

const groupForm = useForm({
    workshop_id: props.workshops[0]?.id ?? 0,
    name: '',
    capacity: 8,
});

const sessionForm = useForm({
    workshop_id: props.workshops[0]?.id ?? 0,
    workshop_group_id: '' as number | '',
    session_number: (props.workshops[0]?.sessions.length ?? 0) + 1,
    title: '',
    starts_at: '',
    ends_at: '',
    join_opens_minutes_before: 60,
    meeting_url: '',
    recording_url: '',
});

watch(selectedWorkshopId, () => {
    sessionForm.workshop_group_id = '';
    sessionForm.session_number = (activeWorkshop.value?.sessions.length ?? 0) + 1;
    sessionForm.clearErrors();
    groupForm.clearErrors();
    const firstSessionId = isRecordedWorkshop.value ? null : (activeWorkshop.value?.sessions[0]?.id ?? null);
    selectedSessionId.value = firstSessionId;
    emit('navigate', {
        workshop_id: selectedWorkshopId.value,
        session_id: firstSessionId,
        session_participants_page: 1,
        session_materials_page: 1,
    });
});

function generateRandomSlugSuffix(length = 5): string {
    const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }

    return result;
}

function slugifyTitle(title: string): string {
    return title
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
}

const slugSuffix = ref(generateRandomSlugSuffix());
const slugManuallyEdited = ref(false);

watch(
    () => workshopForm.title,
    (newTitle) => {
        if (slugManuallyEdited.value) {
            return;
        }

        const base = slugifyTitle(newTitle);
        workshopForm.slug = base ? `${base}-${slugSuffix.value}` : '';
    },
);

function openCreateWorkshop(): void {
    slugSuffix.value = generateRandomSlugSuffix();
    slugManuallyEdited.value = false;
    workshopForm.reset();
    workshopForm.clearErrors();
    createWorkshopOpen.value = true;
}

function submitWorkshop(): void {
    workshopForm.post(storeWorkshop.url(), {
        preserveScroll: true,
        onSuccess: () => {
            workshopForm.reset('title', 'slug', 'subtitle', 'description');
            createWorkshopOpen.value = false;
        },
    });
}

function openCreateGroup(): void {
    groupForm.clearErrors();
    createGroupOpen.value = true;
}

function submitGroup(): void {
    if (!activeWorkshop.value) {
        return;
    }

    groupForm.workshop_id = activeWorkshop.value.id;
    groupForm.post(storeGroup.url(), {
        preserveScroll: true,
        onSuccess: () => {
            groupForm.reset('name');
            createGroupOpen.value = false;
        },
    });
}

function openCreateSession(): void {
    sessionForm.workshop_group_id = '';
    sessionForm.session_number = (activeWorkshop.value?.sessions.length ?? 0) + 1;
    sessionForm.clearErrors();
    createSessionOpen.value = true;
}

function submitSession(): void {
    if (!activeWorkshop.value) {
        return;
    }

    sessionForm.workshop_id = activeWorkshop.value.id;
    sessionForm.post(storeSession.url(), {
        preserveScroll: true,
        onSuccess: () => {
            sessionForm.reset('title', 'starts_at', 'ends_at', 'meeting_url', 'recording_url', 'workshop_group_id');
            sessionForm.session_number = (activeWorkshop.value?.sessions.length ?? 0) + 1;
            createSessionOpen.value = false;
        },
    });
}

const deleteSessionForm = useForm({});
const deletingSession = ref<AdminSessionItem | null>(null);

function confirmDeleteSession(): void {
    if (!deletingSession.value) {
        return;
    }

    deleteSessionForm.delete(destroySession.url(deletingSession.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingSession.value = null;
        },
    });
}

const editingWorkshop = ref<AdminWorkshopItem | null>(null);
const editWorkshopForm = useForm({
    title: '',
    slug: '',
    subtitle: '',
    category: 'Live Online Parent Workshop',
    description: '',
    price: 0,
    currency: 'PHP',
    recording_access_days: 90,
    is_featured: false,
    is_active: true,
});

function openEditWorkshop(workshop: AdminWorkshopItem): void {
    editingWorkshop.value = workshop;
    editWorkshopForm.title = workshop.title;
    editWorkshopForm.slug = workshop.slug;
    editWorkshopForm.subtitle = workshop.subtitle;
    editWorkshopForm.category = workshop.category;
    editWorkshopForm.description = workshop.description;
    editWorkshopForm.price = workshop.price;
    editWorkshopForm.currency = workshop.currency;
    editWorkshopForm.recording_access_days = workshop.recording_access_days;
    editWorkshopForm.is_featured = workshop.is_featured;
    editWorkshopForm.is_active = workshop.is_active;
    editWorkshopForm.clearErrors();
}

function submitEditWorkshop(): void {
    if (!editingWorkshop.value) {
        return;
    }

    editWorkshopForm.put(updateWorkshop.url(editingWorkshop.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingWorkshop.value = null;
        },
    });
}

const editingGroup = ref<AdminGroupItem | null>(null);
const editGroupForm = useForm({
    name: '',
    capacity: 8,
});

function openEditGroup(group: AdminGroupItem): void {
    editingGroup.value = group;
    editGroupForm.name = group.name;
    editGroupForm.capacity = group.capacity;
    editGroupForm.clearErrors();
}

function submitEditGroup(): void {
    if (!editingGroup.value) {
        return;
    }

    editGroupForm.put(updateGroup.url(editingGroup.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingGroup.value = null;
        },
    });
}

const createVariantOpen = ref(false);
const variantForm = useForm<{
    workshop_id: number;
    name: string;
    description: string;
    price: number;
    discounted_price: number | null;
    access_days: number;
    is_active: boolean;
    sort_order: number;
}>({
    workshop_id: props.workshops[0]?.id ?? 0,
    name: '',
    description: '',
    price: 1500,
    discounted_price: null,
    access_days: 30,
    is_active: true,
    sort_order: 1,
});

function openCreateVariant(): void {
    if (!activeWorkshop.value) {
        return;
    }

    variantForm.workshop_id = activeWorkshop.value.id;
    variantForm.name = '';
    variantForm.description = '';
    variantForm.price = 1500;
    variantForm.discounted_price = null;
    variantForm.access_days = 30;
    variantForm.is_active = true;
    variantForm.sort_order = activeWorkshop.value.variants.length + 1;
    variantForm.clearErrors();
    createVariantOpen.value = true;
}

function submitVariant(): void {
    variantForm
        .transform((data) => ({
            ...data,
            discounted_price: data.discounted_price === null || String(data.discounted_price) === '' ? null : data.discounted_price,
        }))
        .post(storeVariant.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createVariantOpen.value = false;
            },
        });
}

const editingVariant = ref<AdminVariantItem | null>(null);
const editVariantForm = useForm<{
    name: string;
    description: string;
    price: number;
    discounted_price: number | null;
    access_days: number;
    is_active: boolean;
    sort_order: number;
}>({
    name: '',
    description: '',
    price: 1500,
    discounted_price: null,
    access_days: 30,
    is_active: true,
    sort_order: 1,
});

function openEditVariant(variant: AdminVariantItem): void {
    editingVariant.value = variant;
    editVariantForm.name = variant.name;
    editVariantForm.description = variant.description ?? '';
    editVariantForm.price = variant.price;
    editVariantForm.discounted_price = variant.discounted_price;
    editVariantForm.access_days = variant.access_days;
    editVariantForm.is_active = variant.is_active;
    editVariantForm.sort_order = variant.sort_order;
    editVariantForm.clearErrors();
}

function submitEditVariant(): void {
    if (!editingVariant.value) {
        return;
    }

    editVariantForm
        .transform((data) => ({
            ...data,
            discounted_price: data.discounted_price === null || String(data.discounted_price) === '' ? null : data.discounted_price,
        }))
        .put(updateVariant.url(editingVariant.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                editingVariant.value = null;
            },
        });
}

const deleteVariantForm = useForm({});
const deletingVariant = ref<AdminVariantItem | null>(null);

function confirmDeleteVariant(): void {
    if (!deletingVariant.value) {
        return;
    }

    deleteVariantForm.delete(destroyVariant.url(deletingVariant.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingVariant.value = null;
        },
    });
}

const copyVariantsOpen = ref(false);
const copyVariantsForm = useForm({
    source_workshop_id: '' as number | '',
    replace_existing: false,
});

const otherWorkshopsWithVariants = computed(() =>
    props.workshops.filter((w) => w.id !== activeWorkshop.value?.id && w.variants.length > 0),
);

const selectedCopySourceWorkshop = computed(() =>
    otherWorkshopsWithVariants.value.find((w) => w.id === copyVariantsForm.source_workshop_id) ?? null,
);

function openCopyVariants(): void {
    copyVariantsForm.source_workshop_id = otherWorkshopsWithVariants.value[0]?.id ?? '';
    copyVariantsForm.replace_existing = false;
    copyVariantsForm.clearErrors();
    copyVariantsOpen.value = true;
}

function submitCopyVariants(): void {
    if (!activeWorkshop.value) {
        return;
    }

    copyVariantsForm.post(copyVariants.url(activeWorkshop.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            copyVariantsOpen.value = false;
        },
    });
}

const editingSession = ref<AdminSessionItem | null>(null);
const editSessionForm = useForm({
    workshop_group_id: '' as number | '',
    session_number: 1,
    title: '',
    starts_at: '',
    ends_at: '',
    join_opens_minutes_before: 60,
    meeting_url: '',
    recording_url: '',
    recording_available_at: '',
});

function openEditSession(session: AdminSessionItem): void {
    editingSession.value = session;
    editSessionForm.workshop_group_id = session.workshop_group_id ?? '';
    editSessionForm.session_number = session.session_number;
    editSessionForm.title = session.title;
    editSessionForm.starts_at = session.starts_at;
    editSessionForm.ends_at = session.ends_at;
    editSessionForm.join_opens_minutes_before = session.join_opens_minutes_before;
    editSessionForm.meeting_url = session.meeting_url ?? '';
    editSessionForm.recording_url = session.recording_url ?? '';
    editSessionForm.recording_available_at = session.recording_available_at ?? '';
    editSessionForm.clearErrors();
}

function submitEditSession(): void {
    if (!editingSession.value) {
        return;
    }

    editSessionForm.put(updateSession.url(editingSession.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingSession.value = null;
        },
    });
}

const createMaterialOpen = ref(false);
const createMaterialFileRef = ref<HTMLInputElement | null>(null);
const materialForm = useForm<{
    workshop_id: number;
    workshop_group_id: number | '';
    type: 'handout' | 'resource_link' | 'recording';
    title: string;
    description: string;
    file: File | null;
    external_url: string;
    is_published: boolean;
}>({
    workshop_id: 0,
    workshop_group_id: '',
    type: 'handout',
    title: '',
    description: '',
    file: null,
    external_url: '',
    is_published: true,
});

function openCreateMaterial(): void {
    if (!activeWorkshop.value) {
        return;
    }

    materialForm.workshop_id = activeWorkshop.value.id;
    materialForm.workshop_group_id = selectedSession.value?.workshop_group_id ?? '';
    materialForm.type = 'handout';
    materialForm.reset('title', 'description', 'file', 'external_url');
    materialForm.is_published = true;
    materialForm.clearErrors();

    if (createMaterialFileRef.value) {
        createMaterialFileRef.value.value = '';
    }

    createMaterialOpen.value = true;
}

function onCreateMaterialFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    materialForm.file = input.files?.[0] ?? null;
}

const { activeUpload, saveAndUpload } = useChunkedMaterialUpload();

function submitCreateMaterial(): void {
    if (materialForm.file) {
        const selectedFile = materialForm.file;
        materialForm.clearErrors();
        void saveAndUpload({
            endpoint: storeMaterial.url(),
            method: 'POST',
            title: materialForm.title || selectedFile.name,
            metadata: {
                workshop_id: materialForm.workshop_id,
                workshop_group_id: materialForm.workshop_group_id === '' ? null : materialForm.workshop_group_id,
                type: materialForm.type,
                title: materialForm.title,
                description: materialForm.description,
                external_url: materialForm.external_url,
                is_published: materialForm.is_published,
            },
            file: selectedFile,
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    materialForm.setError(key as keyof typeof materialForm.errors, msg);
                }
            },
            onMetadataSaved: () => {
                materialForm.reset('title', 'description', 'file', 'external_url');
                if (createMaterialFileRef.value) {
                    createMaterialFileRef.value.value = '';
                }
                createMaterialOpen.value = false;
                router.reload({ only: ['materials', 'session_overview'] });
            },
        });
        return;
    }

    materialForm.post(storeMaterial.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            materialForm.reset('title', 'description', 'file', 'external_url');
            if (createMaterialFileRef.value) {
                createMaterialFileRef.value.value = '';
            }
            createMaterialOpen.value = false;
        },
    });
}

const editingMaterial = ref<AdminMaterialItem | null>(null);
const editMaterialFileRef = ref<HTMLInputElement | null>(null);
const editMaterialForm = useForm<{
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

function openEditMaterial(item: AdminMaterialItem): void {
    editingMaterial.value = item;
    editMaterialForm.workshop_group_id = item.workshop_group_id ?? '';
    editMaterialForm.type = item.type;
    editMaterialForm.title = item.title;
    editMaterialForm.description = item.description ?? '';
    editMaterialForm.file = null;
    editMaterialForm.external_url = item.external_url ?? '';
    editMaterialForm.is_published = item.is_published;
    editMaterialForm.clearErrors();

    if (editMaterialFileRef.value) {
        editMaterialFileRef.value.value = '';
    }
}

function onEditMaterialFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    editMaterialForm.file = input.files?.[0] ?? null;
}

function submitEditMaterial(): void {
    if (!editingMaterial.value) {
        return;
    }

    const materialId = editingMaterial.value.id;

    if (editMaterialForm.file) {
        const selectedFile = editMaterialForm.file;
        editMaterialForm.clearErrors();
        void saveAndUpload({
            endpoint: updateMaterial.url(materialId),
            method: 'PUT',
            title: editMaterialForm.title || selectedFile.name,
            metadata: {
                workshop_group_id: editMaterialForm.workshop_group_id === '' ? null : editMaterialForm.workshop_group_id,
                type: editMaterialForm.type,
                title: editMaterialForm.title,
                description: editMaterialForm.description,
                external_url: editMaterialForm.external_url,
                is_published: editMaterialForm.is_published,
            },
            file: selectedFile,
            onValidationErrors: (errors) => {
                for (const [key, msg] of Object.entries(errors)) {
                    editMaterialForm.setError(key as keyof typeof editMaterialForm.errors, msg);
                }
            },
            onMetadataSaved: () => {
                editingMaterial.value = null;
                router.reload({ only: ['materials', 'session_overview'] });
            },
        });
        return;
    }

    editMaterialForm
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

const playingMaterial = ref<AdminMaterialItem | null>(null);

function isVideoFile(filePath: string | null): boolean {
    if (!filePath) {
        return false;
    }

    return /\.(mp4|webm|mov|m4v|ogg|ogv)$/i.test(filePath);
}

const deleteMaterialForm = useForm({});
const deletingMaterial = ref<AdminMaterialItem | null>(null);

function confirmDeleteMaterial(): void {
    if (!deletingMaterial.value) {
        return;
    }

    deleteMaterialForm.delete(destroyMaterial.url(deletingMaterial.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingMaterial.value = null;
        },
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Workshop Selector & Actions Header -->
        <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-[#1A3668]">Workshops &amp; Sessions</h2>
                    <p v-if="activeWorkshop" class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#475569]">
                        <span>{{ activeWorkshop.category }}</span>
                        <span>·</span>
                        <span class="font-medium text-[#1A3668]">₱{{ activeWorkshop.price.toLocaleString() }}</span>
                        <span>·</span>
                        <span>{{ activeWorkshop.recording_access_days }}d replay access</span>
                        <span>·</span>
                        <span
                            class="font-semibold"
                            :class="activeWorkshop.is_active ? 'text-[#0EA5A4]' : 'text-amber-700'"
                        >
                            {{ activeWorkshop.is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model.number="selectedWorkshopId"
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2 text-sm font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    >
                        <option v-for="w in workshops" :key="w.id" :value="w.id">
                            {{ w.title }}
                        </option>
                    </select>
                    <button
                        v-if="activeWorkshop && permissions?.update !== false"
                        type="button"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#DCE7F0] bg-white text-[#64748B] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                        title="Edit Workshop"
                        aria-label="Edit Workshop"
                        @click="openEditWorkshop(activeWorkshop)"
                    >
                        <Pencil class="h-4 w-4" />
                    </button>
                    <button
                        v-if="permissions?.write !== false"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                        @click="openCreateWorkshop"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>New Workshop</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Cohorts, Variants & Sessions Lists -->
        <div v-if="activeWorkshop" class="grid gap-6 lg:grid-cols-12">
            <!-- Left Column: Pricing Variants + Cohort Groups (for Live Workshops) -->
            <div class="space-y-6" :class="isRecordedWorkshop ? 'lg:col-span-12' : 'lg:col-span-4'">
                <!-- Pricing Variants -->
                <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
                    <div class="flex items-center justify-between gap-2 pb-4">
                        <div class="flex items-center gap-2">
                            <Tag class="h-4 w-4 text-[#E93578]" />
                            <h3 class="text-sm font-bold text-[#1A3668]">Pricing Variants</h3>
                        </div>
                        <div v-if="permissions?.write !== false" class="flex items-center gap-1.5">
                            <button
                                v-if="otherWorkshopsWithVariants.length > 0"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-2.5 py-1 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                                title="Copy pricing variants from another workshop"
                                @click="openCopyVariants"
                            >
                                <Copy class="h-3.5 w-3.5" />
                                <span>Copy</span>
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#FDF2F7] px-3 py-1 text-xs font-semibold text-[#E93578] transition hover:bg-[#E93578] hover:text-white"
                                @click="openCreateVariant"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                <span>Add</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="activeWorkshop.variants.length > 0" class="divide-y divide-[#E2ECF4] border-t border-[#E2ECF4]">
                        <div
                            v-for="variant in activeWorkshop.variants"
                            :key="variant.id"
                            class="flex items-center justify-between gap-3 py-3 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-[#1A3668]">
                                    {{ variant.name }}
                                    <span v-if="!variant.is_active" class="ml-1 text-[10px] text-amber-700">(Inactive)</span>
                                </p>
                                <p class="text-[#475569]">
                                    <template v-if="variant.discounted_price !== null && variant.discounted_price < variant.price">
                                        <span class="mr-1.5 text-[#94A3B8] line-through">₱{{ variant.price.toLocaleString() }}</span>
                                        <span class="font-semibold text-[#E93578]">₱{{ variant.discounted_price.toLocaleString() }}</span>
                                    </template>
                                    <template v-else>
                                        ₱{{ variant.price.toLocaleString() }}
                                    </template>
                                    · {{ variant.access_days }} days access
                                </p>
                            </div>
                            <DropdownMenu v-if="permissions?.update !== false || permissions?.delete !== false">
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                        aria-label="Variant actions"
                                    >
                                        <MoreHorizontal class="h-4 w-4" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-36">
                                    <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditVariant(variant)">
                                        <Pencil class="mr-2 h-3.5 w-3.5" />
                                        Edit Variant
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator v-if="permissions?.update !== false && permissions?.delete !== false" />
                                    <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingVariant = variant">
                                        <Trash2 class="mr-2 h-3.5 w-3.5" />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </div>
                    <p v-else class="border-t border-[#E2ECF4] pt-4 text-xs text-[#64748B]">
                        No variants yet. Add access durations or pricing tiers (e.g. 2 Weeks, 1 Month, 6 Months).
                    </p>
                </div>

                <!-- Cohort Groups (Live Workshops Only) -->
                <div v-if="!isRecordedWorkshop" class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
                    <div class="flex items-center justify-between gap-2 pb-4">
                        <div class="flex items-center gap-2">
                            <FolderPlus class="h-4 w-4 text-[#0EA5A4]" />
                            <h3 class="text-sm font-bold text-[#1A3668]">Cohort Groups</h3>
                        </div>
                        <button
                            v-if="permissions?.write !== false"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                            @click="openCreateGroup"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Add</span>
                        </button>
                    </div>

                    <div v-if="activeWorkshop.groups.length > 0" class="divide-y divide-[#E2ECF4] border-t border-[#E2ECF4]">
                        <div
                            v-for="group in activeWorkshop.groups"
                            :key="group.id"
                            class="flex items-center justify-between gap-3 py-3 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-[#1A3668]">{{ group.name }}</p>
                                <p class="text-[#475569]">
                                    {{ group.enrollments_count }} / {{ group.capacity }} enrolled
                                </p>
                            </div>
                            <button
                                v-if="permissions?.update !== false"
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                title="Edit group"
                                aria-label="Edit group"
                                @click="openEditGroup(group)"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                    <p v-else class="border-t border-[#E2ECF4] pt-4 text-xs text-[#64748B]">
                        No cohort groups created yet.
                    </p>
                </div>
            </div>

            <!-- Live Sessions (Live Workshops Only) -->
            <div v-if="!isRecordedWorkshop" class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                    <div class="flex items-center gap-2">
                        <CalendarPlus class="h-4 w-4 text-[#E93578]" />
                        <h3 class="text-sm font-bold text-[#1A3668]">
                            Scheduled Sessions ({{ filteredSessions.length }})
                        </h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <Search class="absolute top-2 left-2.5 h-3.5 w-3.5 text-[#64748B]" />
                            <input
                                v-model="sessionSearch"
                                type="text"
                                placeholder="Search sessions..."
                                class="w-40 rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none sm:w-48"
                            />
                        </div>
                        <button
                            v-if="permissions?.write !== false"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full bg-[#E93578] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                            @click="openCreateSession"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Schedule</span>
                        </button>
                    </div>
                </div>

                <div
                    v-if="filteredSessions.length > 0"
                    class="max-h-96 space-y-2 overflow-y-auto border-t border-[#E2ECF4] pt-4 pr-1"
                >
                    <div
                        v-for="session in filteredSessions"
                        :key="session.id"
                        class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-xs transition"
                        :class="
                            selectedSession?.id === session.id
                                ? 'border-[#0EA5A4] bg-[#E6F7F7]/50'
                                : 'border-[#E2ECF4] bg-[#F4F8FB]/70 hover:border-[#0EA5A4]/50'
                        "
                    >
                        <button
                            type="button"
                            class="min-w-0 flex-1 text-left"
                            @click="selectSession(session.id)"
                        >
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-[#1A3668]">
                                    #{{ session.session_number }} · {{ session.title }}
                                </span>
                                <span
                                    v-if="selectedSession?.id === session.id"
                                    class="rounded-full bg-[#0EA5A4] px-2 py-0.5 text-[10px] font-semibold text-white"
                                >
                                    Selected
                                </span>
                            </div>
                            <p class="mt-0.5 text-[#475569]">
                                {{ session.group_name }} · {{ session.starts_label }}
                            </p>
                        </button>

                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-white hover:text-[#1A3668]"
                                    aria-label="Session actions"
                                >
                                    <MoreHorizontal class="h-4 w-4" />
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-44">
                                <DropdownMenuItem v-if="permissions?.update !== false" @click="openEditSession(session)">
                                    <Pencil class="mr-2 h-3.5 w-3.5" />
                                    Edit Session
                                </DropdownMenuItem>
                                <DropdownMenuItem v-if="session.meeting_url" as-child>
                                    <a :href="session.meeting_url" target="_blank" rel="noopener noreferrer">
                                        <ExternalLink class="mr-2 h-3.5 w-3.5" />
                                        Open Zoom Link
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem v-if="session.recording_url" as-child>
                                    <a :href="session.recording_url" target="_blank" rel="noopener noreferrer">
                                        <Video class="mr-2 h-3.5 w-3.5" />
                                        Watch Recording
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator v-if="permissions?.delete !== false" />
                                <DropdownMenuItem v-if="permissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingSession = session">
                                    <Trash2 class="mr-2 h-3.5 w-3.5" />
                                    Remove Session
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
                <p v-else class="border-t border-[#E2ECF4] pt-4 text-xs text-[#64748B]">
                    No sessions scheduled for this workshop yet.
                </p>
            </div>
        </div>

        <!-- Session / Workshop Details: Segmented Participants & Materials Inspector -->
        <div
            v-if="activeWorkshop && (isRecordedWorkshop || selectedSession)"
            class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs"
        >
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] pb-4">
                <div>
                    <p class="text-[11px] font-semibold tracking-wider text-[#0EA5A4] uppercase">
                        {{ isRecordedWorkshop ? 'Recorded Seminar Workspace' : 'Session Workspace' }}
                    </p>
                    <h3 class="mt-0.5 text-base font-bold text-[#1A3668]">
                        <template v-if="isRecordedWorkshop">
                            {{ activeWorkshop.title }}
                        </template>
                        <template v-else-if="selectedSession">
                            #{{ selectedSession.session_number }} · {{ selectedSession.title }}
                        </template>
                    </h3>
                    <p class="text-xs text-[#475569]">
                        <template v-if="isRecordedWorkshop">
                            {{ activeWorkshop.category }} · Auto-enrolled upon payment
                        </template>
                        <template v-else-if="selectedSession">
                            {{ selectedSession.group_name }} · {{ selectedSession.starts_label }}
                        </template>
                    </p>
                </div>

                <!-- Segmented Switcher -->
                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-full border border-[#DCE7F0] bg-[#F4F8FB] p-1">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="
                                sessionDetailTab === 'participants'
                                    ? 'bg-[#0EA5A4] text-white shadow-2xs'
                                    : 'text-[#475569] hover:text-[#1A3668]'
                            "
                            @click="sessionDetailTab = 'participants'"
                        >
                            <Users class="h-3.5 w-3.5" />
                            <span>Participants ({{ sessionOverview.participants.total }})</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="
                                sessionDetailTab === 'materials'
                                    ? 'bg-[#0EA5A4] text-white shadow-2xs'
                                    : 'text-[#475569] hover:text-[#1A3668]'
                            "
                            @click="sessionDetailTab = 'materials'"
                        >
                            <FolderOpen class="h-3.5 w-3.5" />
                            <span>Materials ({{ sessionOverview.materials.total }})</span>
                        </button>
                    </div>

                    <button
                        v-if="sessionDetailTab === 'materials' && materialPermissions?.write !== false"
                        type="button"
                        class="inline-flex items-center gap-1 rounded-full bg-[#E93578] px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                        @click="openCreateMaterial"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Add Material</span>
                    </button>
                </div>
            </div>

            <!-- Participants List -->
            <div v-if="sessionDetailTab === 'participants'" class="mt-4">
                <div v-if="sessionOverview.participants.data.length > 0" class="divide-y divide-[#E2ECF4]">
                    <div
                        v-for="participant in sessionOverview.participants.data"
                        :key="participant.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-3.5 text-xs"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[#1A3668]">{{ participant.user_name }}</p>
                            <p class="mt-0.5 text-[#475569]">
                                {{ participant.user_email }}
                                <span v-if="participant.user_phone"> · {{ participant.user_phone }}</span>
                                <span v-if="isRecordedWorkshop && participant.recording_expires_at">
                                    · Access until {{ participant.recording_expires_at }}
                                </span>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full bg-[#E6F7F7] px-2.5 py-1 text-[11px] font-semibold text-[#0EA5A4]">
                                {{
                                    isRecordedWorkshop
                                        ? 'Auto-Enrolled · Self-Paced'
                                        : (participant.group_name ?? 'Assigned')
                                }}
                            </span>
                            <button
                                v-if="!isRecordedWorkshop && canInspect !== false"
                                type="button"
                                class="rounded-full border border-[#DCE7F0] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                                @click="emit('inspect', participant)"
                            >
                                Inspect
                            </button>
                        </div>
                    </div>
                </div>
                <p
                    v-else
                    class="rounded-2xl border border-dashed border-[#DCE7F0] bg-[#F4F8FB] p-6 text-center text-xs text-[#64748B]"
                >
                    {{ isRecordedWorkshop ? 'No participants have enrolled in this recorded seminar yet.' : "No participants are assigned to this session's cohort group yet." }}
                </p>

                <AdminPagination
                    :current-page="sessionOverview.participants.current_page"
                    :last-page="sessionOverview.participants.last_page"
                    :from="sessionOverview.participants.from"
                    :to="sessionOverview.participants.to"
                    :total="sessionOverview.participants.total"
                    item-label="participants"
                    @change="
                        emit('navigate', {
                            workshop_id: activeWorkshop.id,
                            ...(isRecordedWorkshop ? {} : { session_id: selectedSession?.id ?? null }),
                            session_participants_page: $event,
                        })
                    "
                />
            </div>

            <!-- Connected Materials & Recordings List -->
            <div v-else class="mt-4">
                <div
                    v-if="activeUpload"
                    class="mb-4 rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <Loader2 v-if="activeUpload.phase !== 'done' && activeUpload.phase !== 'error'" class="h-4 w-4 animate-spin text-[#0EA5A4]" />
                            <UploadCloud v-else class="h-4 w-4 text-[#0EA5A4]" />
                            <span class="font-bold text-[#1A3668]">{{ activeUpload.title }}</span>
                            <span :class="activeUpload.phase === 'error' ? 'text-rose-600' : 'text-[#0EA5A4]'">
                                — {{ activeUpload.message }}
                            </span>
                        </div>
                        <span class="font-bold text-[#1A3668]">{{ activeUpload.progress }}%</span>
                    </div>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="activeUpload.phase === 'error' ? 'bg-rose-500' : 'bg-[#0EA5A4]'"
                            :style="{ width: `${activeUpload.progress}%` }"
                        />
                    </div>
                </div>

                <div v-if="sessionOverview.materials.data.length > 0" class="divide-y divide-[#E2ECF4]">
                    <div
                        v-for="material in sessionOverview.materials.data"
                        :key="material.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-3.5 text-xs"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-[#1A3668]">{{ material.title }}</p>
                            <p class="mt-0.5 text-[#475569]">
                                {{ material.type }} · {{ material.group_name }} ·
                                <span :class="material.is_published ? 'text-[#0EA5A4] font-semibold' : 'text-amber-700'">
                                    {{ material.is_published ? 'Published' : 'Draft' }}
                                </span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                v-if="material.file_path && isVideoFile(material.file_path)"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                                @click="playingMaterial = material"
                            >
                                <PlayCircle class="h-3.5 w-3.5" />
                                <span>Play Video</span>
                            </button>
                            <a
                                v-else-if="material.file_path"
                                :href="downloadMaterial.url(material.id, { query: { inline: 1 } })"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                            >
                                <FileText class="h-3.5 w-3.5" />
                                <span>View File</span>
                            </a>
                            <a
                                v-else-if="material.external_url"
                                :href="material.external_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            >
                                <ExternalLink class="h-3.5 w-3.5" />
                                <span>Open Link</span>
                            </a>

                            <DropdownMenu v-if="materialPermissions?.update !== false || materialPermissions?.delete !== false || (material.file_path && material.external_url)">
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
                                    <DropdownMenuItem v-if="materialPermissions?.update !== false" @click="openEditMaterial(material)">
                                        <Pencil class="mr-2 h-3.5 w-3.5" />
                                        Edit Material
                                    </DropdownMenuItem>
                                    <DropdownMenuItem v-if="material.file_path && material.external_url" as-child>
                                        <a :href="material.external_url" target="_blank" rel="noopener noreferrer">
                                            <ExternalLink class="mr-2 h-3.5 w-3.5" />
                                            Open Link
                                        </a>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator v-if="materialPermissions?.delete !== false" />
                                    <DropdownMenuItem v-if="materialPermissions?.delete !== false" class="text-red-600 focus:text-red-600" @click="deletingMaterial = material">
                                        <Trash2 class="mr-2 h-3.5 w-3.5" />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </div>
                </div>
                <p
                    v-else
                    class="rounded-2xl border border-dashed border-[#DCE7F0] bg-[#F4F8FB] p-6 text-center text-xs text-[#64748B]"
                >
                    No materials or recordings connected to this session's workshop/group yet.
                </p>

                <AdminPagination
                    :current-page="sessionOverview.materials.current_page"
                    :last-page="sessionOverview.materials.last_page"
                    :from="sessionOverview.materials.from"
                    :to="sessionOverview.materials.to"
                    :total="sessionOverview.materials.total"
                    item-label="materials"
                    @change="
                        emit('navigate', {
                            workshop_id: activeWorkshop.id,
                            ...(isRecordedWorkshop ? {} : { session_id: selectedSession?.id ?? null }),
                            session_materials_page: $event,
                        })
                    "
                />
            </div>
        </div>

        <!-- Create Workshop Dialog -->
        <Dialog :open="createWorkshopOpen" @update:open="createWorkshopOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Create Workshop</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Add a new parent workshop or cohort program.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submitWorkshop">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="workshopForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="workshopForm.errors.title" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Slug</label>
                        <input
                            v-model="workshopForm.slug"
                            type="text"
                            required
                            placeholder="early-language-cohort-a1b2c"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            @input="slugManuallyEdited = true"
                        />
                        <InputError class="mt-1" :message="workshopForm.errors.slug" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Category</label>
                        <select
                            v-model="workshopForm.category"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="Individual Recorded Seminars">Individual Recorded Seminars</option>
                            <option value="Recorded Seminars Bundle">Recorded Seminars Bundle</option>
                            <option value="Live Online Parent Workshop">Live Online Parent Workshop</option>
                        </select>
                        <InputError class="mt-1" :message="workshopForm.errors.category" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Price (PHP)</label>
                        <input
                            v-model.number="workshopForm.price"
                            type="number"
                            min="0"
                            step="1"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="workshopForm.errors.price" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Subtitle</label>
                        <input
                            v-model="workshopForm.subtitle"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="workshopForm.errors.subtitle" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <textarea
                            v-model="workshopForm.description"
                            rows="3"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="workshopForm.errors.description" />
                    </div>

                    <DialogFooter class="gap-2 sm:col-span-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createWorkshopOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="workshopForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ workshopForm.processing ? 'Saving...' : 'Save Workshop' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Create Cohort Group Dialog -->
        <Dialog :open="createGroupOpen" @update:open="createGroupOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Cohort Group</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ activeWorkshop?.title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitGroup">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Group Name</label>
                        <input
                            v-model="groupForm.name"
                            type="text"
                            required
                            placeholder="New group name (e.g., Phrase Users)"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="groupForm.errors.name" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Capacity</label>
                        <input
                            v-model.number="groupForm.capacity"
                            type="number"
                            min="1"
                            required
                            placeholder="Capacity"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="groupForm.errors.capacity" />
                    </div>
                    <InputError :message="groupForm.errors.workshop_id" />

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createGroupOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="groupForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ groupForm.processing ? 'Adding...' : 'Add Cohort Group' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Schedule Session Dialog -->
        <Dialog :open="createSessionOpen" @update:open="createSessionOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Schedule Live Session</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ activeWorkshop?.title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitSession">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Session Title</label>
                        <input
                            v-model="sessionForm.title"
                            type="text"
                            required
                            placeholder="Session title"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="sessionForm.errors.title" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Group</label>
                        <select
                            v-model="sessionForm.workshop_group_id"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="">All Groups (Shared)</option>
                            <option v-for="g in activeWorkshop?.groups ?? []" :key="g.id" :value="g.id">
                                {{ g.name }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="sessionForm.errors.workshop_group_id" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Starts At</label>
                        <input
                            v-model="sessionForm.starts_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="sessionForm.errors.starts_at" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Ends At</label>
                        <input
                            v-model="sessionForm.ends_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="sessionForm.errors.ends_at" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Zoom Meeting URL</label>
                        <input
                            v-model="sessionForm.meeting_url"
                            type="url"
                            placeholder="https://zoom.us/j/..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="sessionForm.errors.meeting_url" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Session #</label>
                            <input
                                v-model.number="sessionForm.session_number"
                                type="number"
                                min="0"
                                max="100"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="sessionForm.errors.session_number" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Opens Before (mins)</label>
                            <input
                                v-model.number="sessionForm.join_opens_minutes_before"
                                type="number"
                                min="0"
                                max="1440"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="sessionForm.errors.join_opens_minutes_before" />
                        </div>
                    </div>
                    <InputError class="sm:col-span-2" :message="sessionForm.errors.workshop_id" />

                    <DialogFooter class="gap-2 sm:col-span-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createSessionOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="sessionForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ sessionForm.processing ? 'Scheduling...' : 'Schedule Session' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Workshop Dialog -->
        <Dialog :open="editingWorkshop !== null" @update:open="(open) => !open && (editingWorkshop = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Workshop</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Update workshop details, pricing, and visibility.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submitEditWorkshop">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="editWorkshopForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.title" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Slug</label>
                        <input
                            v-model="editWorkshopForm.slug"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.slug" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Category</label>
                        <select
                            v-model="editWorkshopForm.category"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="Individual Recorded Seminars">Individual Recorded Seminars</option>
                            <option value="Recorded Seminars Bundle">Recorded Seminars Bundle</option>
                            <option value="Live Online Parent Workshop">Live Online Parent Workshop</option>
                        </select>
                        <InputError class="mt-1" :message="editWorkshopForm.errors.category" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Price (PHP)</label>
                        <input
                            v-model.number="editWorkshopForm.price"
                            type="number"
                            min="0"
                            step="1"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.price" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Subtitle</label>
                        <input
                            v-model="editWorkshopForm.subtitle"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.subtitle" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Recording Access (Days)</label>
                        <input
                            v-model.number="editWorkshopForm.recording_access_days"
                            type="number"
                            min="1"
                            max="3650"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.recording_access_days" />
                    </div>
                    <div class="flex items-center gap-4 pt-5">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                            <input v-model="editWorkshopForm.is_featured" type="checkbox" class="accent-[#0EA5A4]" />
                            <span>Featured</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                            <input v-model="editWorkshopForm.is_active" type="checkbox" class="accent-[#0EA5A4]" />
                            <span>Active</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <textarea
                            v-model="editWorkshopForm.description"
                            rows="3"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editWorkshopForm.errors.description" />
                    </div>

                    <DialogFooter class="gap-2 sm:col-span-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingWorkshop = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editWorkshopForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editWorkshopForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Cohort Group Dialog -->
        <Dialog :open="editingGroup !== null" @update:open="(open) => !open && (editingGroup = null)">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Cohort Group</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Update group name or maximum capacity.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEditGroup">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Group Name</label>
                        <input
                            v-model="editGroupForm.name"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editGroupForm.errors.name" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Capacity</label>
                        <input
                            v-model.number="editGroupForm.capacity"
                            type="number"
                            min="1"
                            max="500"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editGroupForm.errors.capacity" />
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingGroup = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editGroupForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editGroupForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Session Dialog -->
        <Dialog :open="editingSession !== null" @update:open="(open) => !open && (editingSession = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Scheduled Session</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        View or update session schedule, Zoom link, or recording link.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitEditSession">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Session Title</label>
                        <input
                            v-model="editSessionForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.title" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Group</label>
                        <select
                            v-model="editSessionForm.workshop_group_id"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="">All Groups (Shared)</option>
                            <option v-for="g in activeWorkshop?.groups ?? []" :key="g.id" :value="g.id">
                                {{ g.name }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="editSessionForm.errors.workshop_group_id" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Starts At</label>
                        <input
                            v-model="editSessionForm.starts_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.starts_at" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Ends At</label>
                        <input
                            v-model="editSessionForm.ends_at"
                            type="datetime-local"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.ends_at" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Session #</label>
                        <input
                            v-model.number="editSessionForm.session_number"
                            type="number"
                            min="0"
                            max="100"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.session_number" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Opens Before (mins)</label>
                        <input
                            v-model.number="editSessionForm.join_opens_minutes_before"
                            type="number"
                            min="0"
                            max="1440"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.join_opens_minutes_before" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Zoom Meeting URL</label>
                        <input
                            v-model="editSessionForm.meeting_url"
                            type="url"
                            placeholder="https://zoom.us/j/..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.meeting_url" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Recording URL</label>
                        <input
                            v-model="editSessionForm.recording_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.recording_url" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Recording Available At</label>
                        <input
                            v-model="editSessionForm.recording_available_at"
                            type="datetime-local"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editSessionForm.errors.recording_available_at" />
                    </div>

                    <DialogFooter class="gap-2 sm:col-span-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingSession = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editSessionForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editSessionForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingSession !== null"
            title="Remove Scheduled Session"
            :description="`Are you sure you want to remove &quot;${deletingSession?.title ?? ''}&quot;? This action cannot be undone.`"
            :processing="deleteSessionForm.processing"
            @update:open="(open) => !open && (deletingSession = null)"
            @confirm="confirmDeleteSession"
        />

        <!-- Add Material Dialog -->
        <Dialog :open="createMaterialOpen" @update:open="createMaterialOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Material or Recording</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ activeWorkshop?.title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreateMaterial">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Visibility</label>
                            <select
                                v-model="materialForm.workshop_group_id"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="">All Groups</option>
                                <option v-for="g in activeWorkshop?.groups ?? []" :key="g.id" :value="g.id">
                                    {{ g.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="materialForm.errors.workshop_group_id" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Material Type</label>
                            <select
                                v-model="materialForm.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="handout">Handout (PDF / File)</option>
                                <option value="resource_link">Additional Resource Link</option>
                                <option value="recording">Session Recording</option>
                            </select>
                            <InputError class="mt-1" :message="materialForm.errors.type" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="materialForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="materialForm.errors.title" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <input
                            v-model="materialForm.description"
                            type="text"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="materialForm.errors.description" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Private File (Optional)</label>
                        <input
                            ref="createMaterialFileRef"
                            type="file"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onCreateMaterialFileChange"
                        />
                        <InputError class="mt-1" :message="materialForm.errors.file" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL (Optional)</label>
                        <input
                            v-model="materialForm.external_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="materialForm.errors.external_url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="materialForm.is_published" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Publish immediately</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createMaterialOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="materialForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ materialForm.processing ? 'Saving...' : 'Save Material' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Material Dialog -->
        <Dialog :open="editingMaterial !== null" @update:open="(open) => !open && (editingMaterial = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Material</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ editingMaterial?.workshop_title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEditMaterial">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Cohort Visibility</label>
                            <select
                                v-model="editMaterialForm.workshop_group_id"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="">All Groups</option>
                                <option v-for="g in activeWorkshop?.groups ?? []" :key="g.id" :value="g.id">
                                    {{ g.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="editMaterialForm.errors.workshop_group_id" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Material Type</label>
                            <select
                                v-model="editMaterialForm.type"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="handout">Handout (PDF / File)</option>
                                <option value="resource_link">Additional Resource Link</option>
                                <option value="recording">Session Recording</option>
                            </select>
                            <InputError class="mt-1" :message="editMaterialForm.errors.type" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Title</label>
                        <input
                            v-model="editMaterialForm.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editMaterialForm.errors.title" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Description</label>
                        <input
                            v-model="editMaterialForm.description"
                            type="text"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editMaterialForm.errors.description" />
                    </div>

                    <div
                        v-if="editingMaterial?.file_path"
                        class="flex items-center justify-between rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-xs"
                    >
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
                            ref="editMaterialFileRef"
                            type="file"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-1.5 text-xs text-[#1A3668]"
                            @change="onEditMaterialFileChange"
                        />
                        <InputError class="mt-1" :message="editMaterialForm.errors.file" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">External URL (Optional)</label>
                        <input
                            v-model="editMaterialForm.external_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editMaterialForm.errors.external_url" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="editMaterialForm.is_published" type="checkbox" class="accent-[#0EA5A4]" />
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
                            :disabled="editMaterialForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editMaterialForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingMaterial !== null"
            title="Delete Material"
            :description="`Are you sure you want to delete &quot;${deletingMaterial?.title ?? ''}&quot;? This action cannot be undone.`"
            :processing="deleteMaterialForm.processing"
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

        <!-- Create Variant Dialog -->
        <Dialog :open="createVariantOpen" @update:open="createVariantOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add Pricing Variant</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ activeWorkshop?.title }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitVariant">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Variant Name</label>
                        <input
                            v-model="variantForm.name"
                            type="text"
                            required
                            placeholder="e.g., 2 Weeks Access"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="variantForm.errors.name" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Original Price (PHP)</label>
                            <input
                                v-model.number="variantForm.price"
                                type="number"
                                min="0"
                                step="1"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="variantForm.errors.price" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Discounted Price (Optional)</label>
                            <input
                                v-model.number="variantForm.discounted_price"
                                type="number"
                                min="0"
                                step="1"
                                placeholder="e.g., 1100"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="variantForm.errors.discounted_price" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Access Duration (Days)</label>
                        <input
                            v-model.number="variantForm.access_days"
                            type="number"
                            min="1"
                            max="3650"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="variantForm.errors.access_days" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Short Description (Optional)</label>
                        <input
                            v-model="variantForm.description"
                            type="text"
                            placeholder="e.g., Access to workshop recordings for 2 weeks after the workshop."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="variantForm.errors.description" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="variantForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                        <label class="inline-flex items-center gap-2 pt-5 text-xs font-medium text-[#1A3668]">
                            <input v-model="variantForm.is_active" type="checkbox" class="accent-[#0EA5A4]" />
                            <span>Active</span>
                        </label>
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createVariantOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="variantForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ variantForm.processing ? 'Adding...' : 'Add Variant' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Variant Dialog -->
        <Dialog :open="editingVariant !== null" @update:open="(open) => !open && (editingVariant = null)">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit Pricing Variant</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Update variant pricing, access days, or description.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEditVariant">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Variant Name</label>
                        <input
                            v-model="editVariantForm.name"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editVariantForm.errors.name" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Original Price (PHP)</label>
                            <input
                                v-model.number="editVariantForm.price"
                                type="number"
                                min="0"
                                step="1"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editVariantForm.errors.price" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Discounted Price (Optional)</label>
                            <input
                                v-model.number="editVariantForm.discounted_price"
                                type="number"
                                min="0"
                                step="1"
                                placeholder="e.g., 1100"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editVariantForm.errors.discounted_price" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Access Duration (Days)</label>
                        <input
                            v-model.number="editVariantForm.access_days"
                            type="number"
                            min="1"
                            max="3650"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editVariantForm.errors.access_days" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Short Description (Optional)</label>
                        <input
                            v-model="editVariantForm.description"
                            type="text"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="editVariantForm.errors.description" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Sort Order</label>
                            <input
                                v-model.number="editVariantForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                        <label class="inline-flex items-center gap-2 pt-5 text-xs font-medium text-[#1A3668]">
                            <input v-model="editVariantForm.is_active" type="checkbox" class="accent-[#0EA5A4]" />
                            <span>Active</span>
                        </label>
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingVariant = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editVariantForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editVariantForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingVariant !== null"
            title="Delete Pricing Variant"
            :description="`Are you sure you want to delete &quot;${deletingVariant?.name ?? ''}&quot;?`"
            :processing="deleteVariantForm.processing"
            @update:open="(open) => !open && (deletingVariant = null)"
            @confirm="confirmDeleteVariant"
        />

        <!-- Copy Variants From Another Workshop Dialog -->
        <Dialog :open="copyVariantsOpen" @update:open="copyVariantsOpen = $event">
            <DialogContent class="border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Copy Pricing Variants</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Copy pricing variants into <strong class="text-[#1A3668]">{{ activeWorkshop?.title }}</strong> from another workshop.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCopyVariants">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Source Workshop</label>
                        <select
                            v-model="copyVariantsForm.source_workshop_id"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                        >
                            <option value="" disabled>Select a workshop...</option>
                            <option
                                v-for="w in otherWorkshopsWithVariants"
                                :key="w.id"
                                :value="w.id"
                            >
                                {{ w.title }} ({{ w.variants.length }} {{ w.variants.length === 1 ? 'variant' : 'variants' }})
                            </option>
                        </select>
                        <InputError class="mt-1" :message="copyVariantsForm.errors.source_workshop_id" />
                    </div>

                    <div
                        v-if="selectedCopySourceWorkshop"
                        class="space-y-2 rounded-2xl border border-[#DCE7F0] bg-white p-3.5 text-xs"
                    >
                        <p class="font-semibold text-[#1A3668]">Variants to copy:</p>
                        <div class="divide-y divide-[#E2ECF4]">
                            <div
                                v-for="v in selectedCopySourceWorkshop.variants"
                                :key="v.id"
                                class="flex items-center justify-between py-1.5"
                            >
                                <span class="font-medium text-[#1A3668]">{{ v.name }}</span>
                                <span class="text-[#475569]">₱{{ v.price.toLocaleString() }} · {{ v.access_days }}d</span>
                            </div>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#1A3668]">
                        <input v-model="copyVariantsForm.replace_existing" type="checkbox" class="accent-[#0EA5A4]" />
                        <span>Replace existing pricing variants on this workshop</span>
                    </label>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="copyVariantsOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="copyVariantsForm.processing || !copyVariantsForm.source_workshop_id"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            <Copy class="h-3.5 w-3.5" />
                            <span>{{ copyVariantsForm.processing ? 'Copying...' : 'Copy Variants' }}</span>
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
