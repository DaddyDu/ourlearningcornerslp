<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Bookmark,
    BookOpen,
    Calendar,
    ChevronLeft,
    ChevronRight,
    Folder,
    Home,
    Layers,
    Lock,
    MessageSquare,
    MessageSquareHeart,
    QrCode,
    Receipt,
    Search,
    ShieldCheck,
    Sparkles,
    User,
    UserCheck,
    Video,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import JoyfulDashboardBannerIllustration from '@/components/JoyfulDashboardBannerIllustration.vue';
import JoyfulPortalShell, { type PortalBreadcrumb } from '@/components/JoyfulPortalShell.vue';
import MaterialCard from '@/components/parent/MaterialCard.vue';
import ScreeningModal from '@/components/parent/ScreeningModal.vue';
import SessionCard from '@/components/parent/SessionCard.vue';
import StatusHeader from '@/components/parent/StatusHeader.vue';
import OrderPaymentModal from '@/components/public/OrderPaymentModal.vue';
import { dashboard, home } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { store as contactStore } from '@/routes/contact';
import { edit as editProfile } from '@/routes/profile';
import type {
    LearningMaterialItem,
    ParentEnrollment,
    ParentOrderItem,
    WorkshopSessionItem,
} from '@/types/parent';
import type { OrderPopupPayload } from '@/types/workshop';

type ParentNavSection = 'learning' | 'resources' | 'orders' | 'feedback';

const props = defineProps<{
    enrollments: Array<{
        id: number;
        workshop_title: string;
        onboarding_stage: 1 | 2 | 3;
    }>;
    enrollment: ParentEnrollment | null;
    sessions: WorkshopSessionItem[];
    materials: LearningMaterialItem[];
    orders?: ParentOrderItem[];
    paymentMode?: 'gateway' | 'qr_manual';
    qrPayment?: {
        label: string | null;
        account_name: string | null;
        account_number: string | null;
        instructions: string | null;
        image_url: string | null;
    } | null;
    paymongoEnabled?: boolean;
}>();

const page = usePage();
const flashStatus = computed(() => (page.props.flash as { status?: string } | undefined)?.status ?? null);
const currentUser = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => currentUser.value?.role === 'admin');

watch(flashStatus, (status) => {
    if (status) {
        toast.success(status);
    }
});

const activeSection = ref<ParentNavSection>('learning');
const screeningModalOpen = ref(false);
const savedOnly = ref(false);
const workshopSearch = ref('');
const workshopPage = ref(1);
const WORKSHOP_PAGE_SIZE = 5;

const selectedEnrollmentId = computed(() => props.enrollment?.id ?? props.enrollments[0]?.id ?? 0);

function selectEnrollment(id: number): void {
    if (id > 0 && id !== props.enrollment?.id) {
        router.get(
            dashboard.url({ query: { enrollment: id } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }
}

const filteredEnrollments = computed(() => {
    const q = workshopSearch.value.trim().toLowerCase();
    if (q === '') {
        return props.enrollments;
    }

    return props.enrollments.filter((item) =>
        item.workshop_title.toLowerCase().includes(q),
    );
});

const workshopTotalPages = computed(() =>
    Math.max(1, Math.ceil(filteredEnrollments.value.length / WORKSHOP_PAGE_SIZE)),
);

const paginatedEnrollments = computed(() => {
    const start = (workshopPage.value - 1) * WORKSHOP_PAGE_SIZE;

    return filteredEnrollments.value.slice(start, start + WORKSHOP_PAGE_SIZE);
});

watch(workshopSearch, () => {
    workshopPage.value = 1;
});

watch(
    () => props.enrollment?.id,
    (id) => {
        if (!id) {
            return;
        }
        const index = filteredEnrollments.value.findIndex((item) => item.id === id);
        if (index >= 0) {
            workshopPage.value = Math.floor(index / WORKSHOP_PAGE_SIZE) + 1;
        }
    },
    { immediate: true },
);

function stageLabel(stage: 1 | 2 | 3): string {
    if (stage === 1) {
        return 'Stage 1 · Screening Required';
    }
    if (stage === 2) {
        return 'Stage 2 · Under Review';
    }

    return 'Stage 3 · Active';
}

const parentNavItems: Array<{
    id: ParentNavSection;
    label: string;
    icon: typeof Home;
}> = [
    { id: 'learning', label: 'My Learning', icon: Home },
    { id: 'resources', label: 'My Resources', icon: Folder },
    { id: 'orders', label: 'Orders & Transactions', icon: Receipt },
    { id: 'feedback', label: 'My Feedback', icon: MessageSquare },
];

const breadcrumbs = computed<PortalBreadcrumb[]>(() => {
    if (activeSection.value === 'resources') {
        return [{ label: 'My Learning' }, { label: 'My Resources' }];
    }
    if (activeSection.value === 'orders') {
        return [{ label: 'My Learning' }, { label: 'Orders & Transactions' }];
    }
    if (activeSection.value === 'feedback') {
        return [{ label: 'My Learning' }, { label: 'My Feedback' }];
    }
    if (props.enrollment) {
        return [
            { label: 'My Learning' },
            { label: props.enrollment.workshop.category },
            { label: 'Workshop Details' },
        ];
    }

    return [{ label: 'My Learning' }];
});

const orderSearch = ref('');
const orderStatusFilter = ref<'all' | 'pending' | 'paid' | 'failed' | 'refunded'>('all');
const ordersPage = ref(1);
const ORDERS_PAGE_SIZE = 8;
const activeOrderPopup = ref<OrderPopupPayload | null>(null);

const allOrders = computed(() => props.orders ?? []);
const pendingOrdersCount = computed(() => allOrders.value.filter((o) => o.status === 'pending').length);
const paidOrdersCount = computed(() => allOrders.value.filter((o) => o.status === 'paid').length);

const filteredOrders = computed(() => {
    const q = orderSearch.value.trim().toLowerCase();

    return allOrders.value.filter((order) => {
        if (orderStatusFilter.value !== 'all' && order.status !== orderStatusFilter.value) {
            return false;
        }
        if (q !== '') {
            const haystack = `${order.reference_number} ${order.workshop_title} ${order.payment_method_label}`.toLowerCase();
            if (!haystack.includes(q)) {
                return false;
            }
        }

        return true;
    });
});

const ordersTotalPages = computed(() =>
    Math.max(1, Math.ceil(filteredOrders.value.length / ORDERS_PAGE_SIZE)),
);

const paginatedOrders = computed(() => {
    const start = (ordersPage.value - 1) * ORDERS_PAGE_SIZE;

    return filteredOrders.value.slice(start, start + ORDERS_PAGE_SIZE);
});

watch([orderSearch, orderStatusFilter], () => {
    ordersPage.value = 1;
});

function openOrderModal(order: ParentOrderItem): void {
    const mode = props.paymentMode ?? 'gateway';
    const instructions =
        mode === 'qr_manual'
            ? (props.qrPayment?.instructions ||
                'Scan the QR code below to send your payment and wait for admin validation.')
            : 'Complete your payment using the button below.';

    activeOrderPopup.value = {
        order: {
            id: order.id,
            reference_number: order.reference_number,
            amount: order.amount,
            currency: order.currency,
            payment_method: order.payment_method,
            status: order.status,
            paid_at: order.paid_at,
            has_enrollment: order.has_enrollment,
            workshop: {
                title: order.workshop_title,
                slug: order.workshop_slug,
                category: order.workshop_category,
                recording_access_days: order.recording_access_days,
            },
        },
        instructions: {
            reference_number: order.reference_number,
            amount: String(order.amount),
            currency: order.currency,
            payment_method: order.payment_method,
            instructions,
        },
        paymentMode: mode,
        qrPayment: props.qrPayment ?? null,
        paymongoEnabled: props.paymongoEnabled ?? false,
    };
}

function formatPeso(amount: number): string {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);
}

const feedbackForm = useForm({
    name: currentUser.value?.name ?? '',
    email: currentUser.value?.email ?? '',
    subject: 'Workshop Feedback',
    message: '',
});

function submitFeedback(): void {
    feedbackForm.post(contactStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            feedbackForm.reset('message');
        },
    });
}

const visibleMaterials = computed(() => {
    const q = materialSearch.value.trim().toLowerCase();

    return props.materials.filter((material) => {
        if (savedOnly.value && !material.is_saved) {
            return false;
        }

        if (q !== '') {
            const haystack = `${material.title} ${material.description ?? ''}`.toLowerCase();
            if (!haystack.includes(q)) {
                return false;
            }
        }

        return true;
    });
});

const materialSearch = ref('');
const MATERIALS_PAGE_SIZE = 6;
const SESSIONS_PAGE_SIZE = 5;

const recordingsPage = ref(1);
const handoutsPage = ref(1);
const resourcesPage = ref(1);
const sessionsPage = ref(1);

watch([materialSearch, savedOnly, () => props.enrollment?.id], () => {
    recordingsPage.value = 1;
    handoutsPage.value = 1;
    resourcesPage.value = 1;
});

watch(
    () => props.enrollment?.id,
    () => {
        sessionsPage.value = 1;
    },
);

const recordings = computed(() =>
    visibleMaterials.value.filter((m) => m.type === 'recording'),
);
const handouts = computed(() =>
    visibleMaterials.value.filter((m) => m.type === 'handout'),
);
const additionalResources = computed(() =>
    visibleMaterials.value.filter((m) => m.type === 'resource_link'),
);

const recordingsTotalPages = computed(() => Math.max(1, Math.ceil(recordings.value.length / MATERIALS_PAGE_SIZE)));
const handoutsTotalPages = computed(() => Math.max(1, Math.ceil(handouts.value.length / MATERIALS_PAGE_SIZE)));
const resourcesTotalPages = computed(() => Math.max(1, Math.ceil(additionalResources.value.length / MATERIALS_PAGE_SIZE)));
const sessionsTotalPages = computed(() => Math.max(1, Math.ceil(props.sessions.length / SESSIONS_PAGE_SIZE)));

const paginatedRecordings = computed(() => {
    const start = (recordingsPage.value - 1) * MATERIALS_PAGE_SIZE;

    return recordings.value.slice(start, start + MATERIALS_PAGE_SIZE);
});

const paginatedHandouts = computed(() => {
    const start = (handoutsPage.value - 1) * MATERIALS_PAGE_SIZE;

    return handouts.value.slice(start, start + MATERIALS_PAGE_SIZE);
});

const paginatedResources = computed(() => {
    const start = (resourcesPage.value - 1) * MATERIALS_PAGE_SIZE;

    return additionalResources.value.slice(start, start + MATERIALS_PAGE_SIZE);
});

const paginatedSessions = computed(() => {
    const start = (sessionsPage.value - 1) * SESSIONS_PAGE_SIZE;

    return props.sessions.slice(start, start + SESSIONS_PAGE_SIZE);
});

const savedCount = computed(() =>
    props.materials.filter((m) => m.is_saved).length,
);
</script>

<template>
    <Head title="Parent / Customer Portal" />

    <JoyfulPortalShell :breadcrumbs="breadcrumbs">
        <template #sidebar>
            <nav aria-label="Parent portal navigation" class="space-y-1.5">
                <button
                    v-for="item in parentNavItems"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition"
                    :class="
                        activeSection === item.id
                            ? 'bg-[#E6F7F7] font-semibold text-[#0EA5A4]'
                            : 'text-[#334155] hover:bg-[#F4F8FB] hover:text-[#1A3668]'
                    "
                    @click="activeSection = item.id"
                >
                    <span class="flex items-center gap-3">
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            :class="activeSection === item.id ? 'text-[#0EA5A4]' : 'text-[#64748B]'"
                        />
                        <span>{{ item.label }}</span>
                    </span>
                    <span
                        v-if="item.id === 'orders' && pendingOrdersCount > 0"
                        class="rounded-full bg-[#FDF2F7] px-2 py-0.5 text-[11px] font-bold text-[#E93578]"
                    >
                        {{ pendingOrdersCount }}
                    </span>
                </button>

                <Link
                    :href="editProfile()"
                    class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                >
                    <User class="h-4 w-4 shrink-0 text-[#64748B]" />
                    <span>My Account</span>
                </Link>

                <div v-if="isAdmin" class="border-t border-[#E2ECF4] pt-3">
                    <Link
                        :href="adminDashboard()"
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#FFF0F6] hover:text-[#E93578]"
                    >
                        <ShieldCheck class="h-4 w-4 shrink-0 text-[#E93578]" />
                        <span>Back to Admin Portal</span>
                    </Link>
                </div>
            </nav>
        </template>

        <div class="flex flex-col gap-6 pb-8">
        <div
            v-if="flashStatus"
            class="rounded-2xl border border-[#B9D8CF] bg-[#E7F1EE] px-4 py-3 text-sm font-medium text-[#24584F]"
        >
            {{ flashStatus }}
        </div>

        <!-- Paginated Registered Workshops List -->
        <section
            v-if="enrollments.length > 0 && activeSection !== 'feedback' && activeSection !== 'orders'"
            class="rounded-3xl border border-[#DCE7F0] bg-white p-5 shadow-2xs sm:p-6"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#E6F7F7] text-[#0EA5A4]">
                        <Layers class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-[#1A3668] sm:text-base">
                            My Registered Workshops ({{ enrollments.length }})
                        </h2>
                        <p class="text-xs text-[#64748B]">
                            Select a workshop below to view its schedule, materials, and recordings.
                        </p>
                    </div>
                </div>

                <div v-if="enrollments.length > 5" class="relative w-full sm:w-64">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#94A3B8]" />
                    <input
                        v-model="workshopSearch"
                        type="text"
                        placeholder="Search your workshops..."
                        class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-2 pr-3 pl-8 text-xs text-[#1A3668] placeholder:text-[#94A3B8] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                    />
                </div>
            </div>

            <div v-if="paginatedEnrollments.length > 0" class="mt-4 space-y-2.5">
                <button
                    v-for="item in paginatedEnrollments"
                    :key="item.id"
                    type="button"
                    class="flex w-full flex-wrap items-center justify-between gap-3 rounded-2xl border-2 px-4 py-3.5 text-left transition"
                    :class="
                        selectedEnrollmentId === item.id
                            ? 'border-[#0EA5A4] bg-[#E6F7F7]/65 shadow-2xs'
                            : 'border-[#E2ECF4] bg-[#F4F8FB]/70 hover:border-[#0EA5A4]/50 hover:bg-white'
                    "
                    @click="selectEnrollment(item.id)"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-[#1A3668]">
                                {{ item.workshop_title }}
                            </span>
                            <span
                                v-if="selectedEnrollmentId === item.id"
                                class="inline-flex items-center rounded-full bg-[#0EA5A4] px-2.5 py-0.5 text-[11px] font-semibold text-white"
                            >
                                Selected
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-[#475569]">
                            {{ stageLabel(item.onboarding_stage) }}
                        </p>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="
                            selectedEnrollmentId === item.id
                                ? 'bg-white text-[#0EA5A4] shadow-2xs'
                                : 'border border-[#DCE7F0] bg-white text-[#1A3668]'
                        "
                    >
                        {{ selectedEnrollmentId === item.id ? 'Viewing Below' : 'Select Workshop' }}
                    </span>
                </button>
            </div>
            <p
                v-else
                class="mt-4 rounded-2xl border border-dashed border-[#DCE7F0] bg-[#F4F8FB] p-6 text-center text-xs text-[#64748B]"
            >
                No workshops match "{{ workshopSearch }}".
            </p>

            <div
                v-if="workshopTotalPages > 1"
                class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#E2ECF4] pt-3.5 text-xs text-[#475569]"
            >
                <span>
                    Page <strong class="text-[#1A3668]">{{ workshopPage }}</strong> of
                    <strong class="text-[#1A3668]">{{ workshopTotalPages }}</strong>
                </span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :disabled="workshopPage <= 1"
                        class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3.5 py-1.5 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                        @click="workshopPage--"
                    >
                        <ChevronLeft class="h-3.5 w-3.5" />
                        <span>Previous</span>
                    </button>
                    <button
                        type="button"
                        :disabled="workshopPage >= workshopTotalPages"
                        class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3.5 py-1.5 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                        @click="workshopPage++"
                    >
                        <span>Next</span>
                        <ChevronRight class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </section>

        <!-- My Feedback View -->
        <section
            v-if="activeSection === 'feedback'"
            class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs sm:p-8"
        >
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#FFF0F6] text-[#E93578]">
                    <MessageSquareHeart class="h-5 w-5" />
                </span>
                <div>
                    <h1 class="text-xl font-bold text-[#1A3668]">My Feedback</h1>
                    <p class="text-xs text-[#64748B]">
                        Share your thoughts, wins, or questions with Teacher Jacq.
                    </p>
                </div>
            </div>

            <form class="mt-6 max-w-2xl space-y-4" @submit.prevent="submitFeedback">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#334155]">Your Name</label>
                        <input
                            v-model="feedbackForm.name"
                            type="text"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-[#F8FAFC] px-3.5 py-2.5 text-sm focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="feedbackForm.errors.name" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#334155]">Email</label>
                        <input
                            v-model="feedbackForm.email"
                            type="email"
                            required
                            class="w-full rounded-xl border border-[#DCE7F0] bg-[#F8FAFC] px-3.5 py-2.5 text-sm focus:border-[#0EA5A4] focus:outline-none"
                        />
                        <InputError class="mt-1" :message="feedbackForm.errors.email" />
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155]">Topic</label>
                    <input
                        v-model="feedbackForm.subject"
                        type="text"
                        required
                        class="w-full rounded-xl border border-[#DCE7F0] bg-[#F8FAFC] px-3.5 py-2.5 text-sm focus:border-[#0EA5A4] focus:outline-none"
                    />
                    <InputError class="mt-1" :message="feedbackForm.errors.subject" />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155]">Your Feedback or Reflection</label>
                    <textarea
                        v-model="feedbackForm.message"
                        rows="4"
                        required
                        placeholder="How has the workshop been helping your family at home?"
                        class="w-full rounded-xl border border-[#DCE7F0] bg-[#F8FAFC] px-3.5 py-2.5 text-sm focus:border-[#0EA5A4] focus:outline-none"
                    />
                    <InputError class="mt-1" :message="feedbackForm.errors.message" />
                </div>

                <button
                    type="submit"
                    :disabled="feedbackForm.processing"
                    class="rounded-full bg-[#E93578] px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#D42667] disabled:opacity-60"
                >
                    {{ feedbackForm.processing ? 'Sending...' : 'Send Feedback' }}
                </button>
            </form>
        </section>

        <!-- Orders & Transactions View -->
        <section
            v-else-if="activeSection === 'orders'"
            class="space-y-5"
        >
            <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#E6F7F7] text-[#0EA5A4]">
                            <Receipt class="h-5 w-5" />
                        </span>
                        <div>
                            <h1 class="text-xl font-bold text-[#1A3668]">Orders &amp; Transactions</h1>
                            <p class="text-xs text-[#64748B]">
                                View all your workshop registrations, payment references, and validation status.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full bg-[#F4F8FB] px-3 py-1 font-semibold text-[#1A3668]">
                            Total: {{ allOrders.length }}
                        </span>
                        <span class="rounded-full bg-[#E6F7F7] px-3 py-1 font-semibold text-[#0EA5A4]">
                            Paid: {{ paidOrdersCount }}
                        </span>
                        <span
                            v-if="pendingOrdersCount > 0"
                            class="rounded-full bg-[#FDF2F7] px-3 py-1 font-semibold text-[#E93578]"
                        >
                            Pending: {{ pendingOrdersCount }}
                        </span>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="relative w-full sm:w-72">
                        <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#94A3B8]" />
                        <input
                            v-model="orderSearch"
                            type="text"
                            placeholder="Search reference or workshop..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-2 pr-3 pl-8 text-xs text-[#1A3668] placeholder:text-[#94A3B8] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="orderStatusFilter"
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-2 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                    >
                        <option value="all">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>

                <div v-if="paginatedOrders.length > 0" class="mt-5 overflow-x-auto rounded-2xl border border-[#E2ECF4]">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                            <tr>
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3">Workshop</th>
                                <th class="px-4 py-3">Method</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2ECF4]">
                            <tr v-for="order in paginatedOrders" :key="order.id" class="transition hover:bg-[#F4F8FB]/60">
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-[#1A3668]">
                                    <div>{{ order.reference_number }}</div>
                                    <div v-if="order.gateway_transaction_id" class="mt-0.5 text-[11px] font-normal text-[#64748B]">
                                        TXN: {{ order.gateway_transaction_id }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-[#1A3668]">{{ order.workshop_title }}</p>
                                    <p v-if="order.variant_name" class="text-xs text-[#64748B]">{{ order.variant_name }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-[#475569]">
                                    {{ order.payment_method_label }}
                                </td>
                                <td class="px-4 py-3.5 font-bold text-[#1A3668]">
                                    {{ formatPeso(order.amount) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
                                        :class="
                                            order.status === 'paid'
                                                ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                                : order.status === 'pending'
                                                    ? 'bg-amber-100 text-amber-800'
                                                    : 'bg-rose-100 text-rose-700'
                                        "
                                    >
                                        {{ order.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#64748B]">
                                    <div>{{ order.paid_at || order.created_at }}</div>
                                    <div v-if="order.paid_at" class="text-[11px] text-[#0EA5A4]">Paid</div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <button
                                        v-if="order.status === 'pending'"
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                                        @click="openOrderModal(order)"
                                    >
                                        <QrCode class="h-3.5 w-3.5" />
                                        <span>{{ paymentMode === 'qr_manual' ? 'View QR' : 'Pay Now' }}</span>
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="inline-flex items-center rounded-full border border-[#DCE7F0] bg-white px-3 py-1 text-xs font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                                        @click="openOrderModal(order)"
                                    >
                                        Receipt
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="mt-5 rounded-2xl border border-dashed border-[#DCE7F0] bg-[#F4F8FB] p-8 text-center text-sm text-[#475569]"
                >
                    No orders or transactions match your filter.
                </div>

                <div
                    v-if="ordersTotalPages > 1"
                    class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E2ECF4] bg-[#F4F8FB] px-4 py-2.5 text-xs text-[#475569]"
                >
                    <span>
                        Page <strong class="text-[#1A3668]">{{ ordersPage }}</strong> of
                        <strong class="text-[#1A3668]">{{ ordersTotalPages }}</strong>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            :disabled="ordersPage <= 1"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1 font-semibold text-[#1A3668] hover:border-[#0EA5A4] disabled:opacity-45"
                            @click="ordersPage--"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                            <span>Prev</span>
                        </button>
                        <button
                            type="button"
                            :disabled="ordersPage >= ordersTotalPages"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3 py-1 font-semibold text-[#1A3668] hover:border-[#0EA5A4] disabled:opacity-45"
                            @click="ordersPage++"
                        >
                            <span>Next</span>
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Empty State -->
        <div
            v-else-if="!enrollment"
            class="rounded-3xl border border-[#E8E2D6] bg-white p-10 text-center shadow-xs"
        >
            <span
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E7F1EE] text-[#2F6F65]"
            >
                <Sparkles class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-xl font-bold text-[#1F2D2B]">
                Welcome to Your Parent Portal
            </h1>
            <p class="mx-auto mt-2 max-w-md text-sm text-[#52635E]">
                You don’t have an active workshop enrollment yet. Explore Teacher Jacq’s upcoming cohorts and parent coaching programs to get started.
            </p>
            <Link
                :href="home()"
                class="mt-6 inline-flex items-center rounded-full bg-[#D96B43] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-[#C35A34]"
            >
                Browse Workshops
            </Link>
        </div>

        <template v-else>
            <!-- Joyful Pastel Workshop Hero Banner -->
            <div
                class="relative overflow-hidden rounded-3xl border border-[#E2ECF4] bg-gradient-to-r from-[#FFF0F6] via-[#F7F6FD] to-[#EBF6FD] p-6 shadow-xs sm:p-8"
            >
                <div class="grid items-center gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <span
                            class="inline-flex items-center rounded-full bg-[#FDE4EE] px-3.5 py-1 text-[11px] font-bold tracking-wider text-[#E93578] uppercase"
                        >
                            {{ enrollment.workshop.category }}
                        </span>

                        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-[#1A3668] sm:text-3xl lg:text-4xl">
                            {{ enrollment.workshop.title }}
                        </h1>

                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-[#475569] sm:text-sm">
                            <span class="inline-flex items-center gap-1.5">
                                <Video class="h-4 w-4 text-[#0EA5A4]" />
                                Online via Zoom
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Calendar class="h-4 w-4 text-[#0EA5A4]" />
                                {{ sessions.length > 0 ? `${sessions.length} Live Session${sessions.length > 1 ? 's' : ''}` : 'Live Cohort Sessions' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <UserCheck class="h-4 w-4 text-[#0EA5A4]" />
                                With Teacher Jacq
                            </span>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <JoyfulDashboardBannerIllustration />
                    </div>
                </div>
            </div>

            <!-- 4-Card Status Header (shown on My Learning) -->
            <StatusHeader
                v-if="activeSection === 'learning'"
                :enrollment="enrollment"
                @open-screening="screeningModalOpen = true"
            />

            <!-- Stage 1 & Stage 2: Locked View -->
            <div
                v-if="enrollment.onboarding_stage < 3"
                class="grid gap-6 lg:grid-cols-2"
            >
                <section class="rounded-3xl border border-dashed border-[#D8D1C5] bg-white/80 p-7">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#F4EFE6] text-[#7A8884]"
                        >
                            <Lock class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-[#1F2D2B]">
                                Your Workshop Sessions
                            </h2>
                            <p class="text-xs font-medium text-[#7A8884]">Locked until group assignment</p>
                        </div>
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-[#52635E]">
                        {{
                            enrollment.onboarding_stage === 1
                                ? 'Complete your screening form first so Teacher Jacq can match your family to a cohort. Session dates and Zoom links appear here after group assignment.'
                                : 'Your screening form is under review. Live Zoom schedules and session links will unlock automatically as soon as your group is assigned.'
                        }}
                    </p>
                </section>

                <section class="rounded-3xl border border-dashed border-[#D8D1C5] bg-white/80 p-7">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#F4EFE6] text-[#7A8884]"
                        >
                            <Lock class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-[#1F2D2B]">
                                Your Learning Materials
                            </h2>
                            <p class="text-xs font-medium text-[#7A8884]">Locked until group assignment</p>
                        </div>
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-[#52635E]">
                        Group-specific handouts, session recordings, and additional home-strategy resources will appear here once Teacher Jacq assigns your cohort.
                    </p>
                </section>
            </div>

            <!-- Stage 3: Active Cohort Access -->
            <template v-else>
                <!-- Workshop Sessions (shown on My Learning) -->
                <section v-if="activeSection === 'learning'" class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <Video class="h-5 w-5 text-[#2F6F65]" />
                        <h2 class="text-xl font-bold text-[#1F2D2B]">
                            Your Workshop Sessions
                        </h2>
                    </div>

                    <div v-if="sessions.length > 0" class="space-y-3">
                        <SessionCard
                            v-for="session in paginatedSessions"
                            :key="session.id"
                            :session="session"
                        />

                        <div
                            v-if="sessionsTotalPages > 1"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E8E2D6] bg-white px-4 py-2.5 text-xs text-[#52635E]"
                        >
                            <span>
                                Page <strong class="text-[#1F2D2B]">{{ sessionsPage }}</strong> of
                                <strong class="text-[#1F2D2B]">{{ sessionsTotalPages }}</strong>
                                ({{ sessions.length }} sessions)
                            </span>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    :disabled="sessionsPage <= 1"
                                    class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                    @click="sessionsPage--"
                                >
                                    <ChevronLeft class="h-3.5 w-3.5" />
                                    <span>Prev</span>
                                </button>
                                <button
                                    type="button"
                                    :disabled="sessionsPage >= sessionsTotalPages"
                                    class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                    @click="sessionsPage++"
                                >
                                    <span>Next</span>
                                    <ChevronRight class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <p v-else class="rounded-2xl border border-[#E8E2D6] bg-white p-6 text-sm text-[#52635E]">
                        No sessions scheduled for your group yet.
                    </p>
                </section>

                <!-- Learning Materials -->
                <section class="space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <BookOpen class="h-5 w-5 text-[#2F6F65]" />
                            <h2 class="text-xl font-bold text-[#1F2D2B]">
                                Your Learning Materials
                            </h2>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="relative">
                                <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#7A8884]" />
                                <input
                                    v-model="materialSearch"
                                    type="text"
                                    placeholder="Search recordings, handouts..."
                                    class="w-48 rounded-full border border-[#E2DBD0] bg-white py-2 pr-3.5 pl-8 text-xs text-[#1F2D2B] focus:border-[#2F6F65] focus:outline-none sm:w-56"
                                />
                            </div>

                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold transition"
                                :class="
                                    savedOnly
                                        ? 'border-[#D96B43] bg-[#FDF3EE] text-[#B8522E]'
                                        : 'border-[#E2DBD0] bg-white text-[#52635E] hover:border-[#2F6F65]'
                                "
                                @click="savedOnly = !savedOnly"
                            >
                                <Bookmark class="h-3.5 w-3.5" :class="{ 'fill-current': savedOnly }" />
                                <span>Saved Resources ({{ savedCount }})</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="visibleMaterials.length === 0" class="rounded-2xl border border-[#E8E2D6] bg-white p-6 text-sm text-[#52635E]">
                        {{
                            materialSearch.trim() !== ''
                                ? `No materials match "${materialSearch}".`
                                : savedOnly
                                  ? 'You have not bookmarked any resources yet.'
                                  : 'No learning materials published yet.'
                        }}
                    </div>

                    <div v-else class="space-y-6">
                        <div v-if="recordings.length > 0" class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold tracking-wider text-[#5A6D68] uppercase">
                                    Session Recordings ({{ recordings.length }})
                                </h3>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                <MaterialCard
                                    v-for="material in paginatedRecordings"
                                    :key="material.id"
                                    :material="material"
                                />
                            </div>
                            <div
                                v-if="recordingsTotalPages > 1"
                                class="flex items-center justify-between gap-3 rounded-2xl border border-[#E8E2D6] bg-white px-4 py-2.5 text-xs text-[#52635E]"
                            >
                                <span>
                                    Page <strong class="text-[#1F2D2B]">{{ recordingsPage }}</strong> of
                                    <strong class="text-[#1F2D2B]">{{ recordingsTotalPages }}</strong>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        :disabled="recordingsPage <= 1"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="recordingsPage--"
                                    >
                                        <ChevronLeft class="h-3.5 w-3.5" />
                                        <span>Prev</span>
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="recordingsPage >= recordingsTotalPages"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="recordingsPage++"
                                    >
                                        <span>Next</span>
                                        <ChevronRight class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="handouts.length > 0" class="space-y-3">
                            <h3 class="text-sm font-semibold tracking-wider text-[#5A6D68] uppercase">
                                Handouts ({{ handouts.length }})
                            </h3>
                            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                <MaterialCard
                                    v-for="material in paginatedHandouts"
                                    :key="material.id"
                                    :material="material"
                                />
                            </div>
                            <div
                                v-if="handoutsTotalPages > 1"
                                class="flex items-center justify-between gap-3 rounded-2xl border border-[#E8E2D6] bg-white px-4 py-2.5 text-xs text-[#52635E]"
                            >
                                <span>
                                    Page <strong class="text-[#1F2D2B]">{{ handoutsPage }}</strong> of
                                    <strong class="text-[#1F2D2B]">{{ handoutsTotalPages }}</strong>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        :disabled="handoutsPage <= 1"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="handoutsPage--"
                                    >
                                        <ChevronLeft class="h-3.5 w-3.5" />
                                        <span>Prev</span>
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="handoutsPage >= handoutsTotalPages"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="handoutsPage++"
                                    >
                                        <span>Next</span>
                                        <ChevronRight class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="additionalResources.length > 0" class="space-y-3">
                            <h3 class="text-sm font-semibold tracking-wider text-[#5A6D68] uppercase">
                                Additional Resources ({{ additionalResources.length }})
                            </h3>
                            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                <MaterialCard
                                    v-for="material in paginatedResources"
                                    :key="material.id"
                                    :material="material"
                                />
                            </div>
                            <div
                                v-if="resourcesTotalPages > 1"
                                class="flex items-center justify-between gap-3 rounded-2xl border border-[#E8E2D6] bg-white px-4 py-2.5 text-xs text-[#52635E]"
                            >
                                <span>
                                    Page <strong class="text-[#1F2D2B]">{{ resourcesPage }}</strong> of
                                    <strong class="text-[#1F2D2B]">{{ resourcesTotalPages }}</strong>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        :disabled="resourcesPage <= 1"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="resourcesPage--"
                                    >
                                        <ChevronLeft class="h-3.5 w-3.5" />
                                        <span>Prev</span>
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="resourcesPage >= resourcesTotalPages"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#E2DBD0] bg-[#FDFBF7] px-3 py-1 font-semibold text-[#1F2D2B] hover:border-[#2F6F65] disabled:opacity-45"
                                        @click="resourcesPage++"
                                    >
                                        <span>Next</span>
                                        <ChevronRight class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="rounded-2xl bg-[#F4EFE6] px-4 py-3 text-xs text-[#52635E]">
                        Note: Handouts and additional resources remain accessible permanently even after your recording access window expires.
                    </p>
                </section>
            </template>

            <ScreeningModal
                v-if="enrollment.screening_status === 'required'"
                :open="screeningModalOpen"
                :enrollment-id="enrollment.id"
                :workshop-title="enrollment.workshop.title"
                :questions="enrollment.screening_questions"
                @close="screeningModalOpen = false"
            />
        </template>
        </div>

        <OrderPaymentModal
            :order-popup="activeOrderPopup"
            @close="activeOrderPopup = null"
        />
    </JoyfulPortalShell>
</template>
