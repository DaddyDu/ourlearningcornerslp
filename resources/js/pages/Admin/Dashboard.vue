<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    Calendar,
    ClipboardCheck,
    CircleHelp,
    CreditCard,
    Database,
    DollarSign,
    FileText,
    Folder,
    Home,
    KeyRound,
    Layers,
    Search,
    Share2,
    Shield,
    SlidersHorizontal,
    User,
    UserCheck,
    Users,
    Video,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminActivityLogs from '@/components/admin/AdminActivityLogs.vue';
import AdminDatabaseControl from '@/components/admin/AdminDatabaseControl.vue';
import AdminFaqManager from '@/components/admin/AdminFaqManager.vue';
import AdminFormBuilder from '@/components/admin/AdminFormBuilder.vue';
import AdminMaterialsManager from '@/components/admin/AdminMaterialsManager.vue';
import AdminOrdersManager from '@/components/admin/AdminOrdersManager.vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import AdminParentAccess from '@/components/admin/AdminParentAccess.vue';
import AdminReviewDrawer from '@/components/admin/AdminReviewDrawer.vue';
import AdminSocialLinksManager from '@/components/admin/AdminSocialLinksManager.vue';
import AdminUsersManager from '@/components/admin/AdminUsersManager.vue';
import AdminWorkshopsManager from '@/components/admin/AdminWorkshopsManager.vue';
import JoyfulDashboardBannerIllustration from '@/components/JoyfulDashboardBannerIllustration.vue';
import JoyfulPortalShell, { type PortalBreadcrumb } from '@/components/JoyfulPortalShell.vue';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as editProfile } from '@/routes/profile';
import type {
    AdminActivityLogItem,
    AdminDatabaseTableItem,
    AdminEnrollmentItem,
    AdminFaqItem,
    AdminFilters,
    AdminFreeResourceItem,
    AdminGroupItem,
    AdminKpis,
    AdminMaterialItem,
    AdminModuleKey,
    AdminOrderItem,
    AdminParentAccessItem,
    AdminPaymentControl,
    AdminPermissionsMap,
    AdminSessionOverview,
    AdminSocialLinkItem,
    AdminUserItem,
    AdminWorkshopItem,
    PaginatedData,
} from '@/types/admin';

const props = defineProps<{
    is_super_admin: boolean;
    permissions: AdminPermissionsMap;
    database_tables: AdminDatabaseTableItem[];
    kpis: AdminKpis;
    enrollments: PaginatedData<AdminEnrollmentItem>;
    pending_reviews_preview: AdminEnrollmentItem[];
    workshops: AdminWorkshopItem[];
    materials: PaginatedData<AdminMaterialItem>;
    free_resources: AdminFreeResourceItem[];
    orders: PaginatedData<AdminOrderItem>;
    payment_control: AdminPaymentControl;
    parent_accounts: PaginatedData<AdminParentAccessItem>;
    social_links: AdminSocialLinkItem[];
    faqs: AdminFaqItem[];
    users: PaginatedData<AdminUserItem>;
    activity_logs: PaginatedData<AdminActivityLogItem>;
    session_overview: AdminSessionOverview;
    filters: AdminFilters;
}>();

const page = usePage();
const flashStatus = computed(() => (page.props.flash as { status?: string } | undefined)?.status ?? null);

watch(flashStatus, (status) => {
    if (status) {
        toast.success(status);
    }
});

type AdminTab = AdminModuleKey | 'database_control';

const allTabs: Array<{ id: AdminTab; label: string; icon: typeof Home; superAdminOnly?: boolean }> = [
    { id: 'overview', label: 'Overview', icon: Home },
    { id: 'reviews', label: 'Registrations & Reviews', icon: ClipboardCheck },
    { id: 'workshops', label: 'Workshops & Sessions', icon: Calendar },
    { id: 'materials', label: 'Materials & Recordings', icon: Folder },
    { id: 'orders', label: 'Orders & Payments', icon: CreditCard },
    { id: 'forms', label: 'Screening Form Builder', icon: SlidersHorizontal },
    { id: 'parent_access', label: 'Parent Access', icon: KeyRound },
    { id: 'social_links', label: 'Social Media Links', icon: Share2 },
    { id: 'faqs', label: 'Frequently Asked Questions', icon: CircleHelp },
    { id: 'users', label: 'Users & Access', icon: Shield },
    { id: 'activity_logs', label: 'Activity Logs', icon: Activity },
    { id: 'database_control', label: 'Database Control', icon: Database, superAdminOnly: true },
];

const tabs = computed(() =>
    allTabs.filter((tab) => {
        if (tab.superAdminOnly) {
            return props.is_super_admin;
        }

        return props.permissions[tab.id as AdminModuleKey]?.read;
    }),
);

const activeTab = ref<AdminTab>(tabs.value[0]?.id ?? 'overview');

const searchQuery = ref(props.filters.search ?? '');
const stageFilter = ref<string>(props.filters.stage ?? 'all');
const groupFilter = ref<string>(props.filters.group ?? 'all');
const reviewingEnrollment = ref<AdminEnrollmentItem | null>(null);

const allGroups = computed<AdminGroupItem[]>(() =>
    props.workshops.flatMap((w) => w.groups),
);

const pendingReviewQueue = computed(() => props.pending_reviews_preview);

function visitDashboard(overrides: Record<string, string | number | null | undefined>): void {
    const query: Record<string, string | number> = {
        search: searchQuery.value.trim(),
        stage: stageFilter.value,
        group: groupFilter.value,
        material_workshop: props.filters.material_workshop,
        material_search: props.filters.material_search,
        order_search: props.filters.order_search,
        order_status: props.filters.order_status,
        user_search: props.filters.user_search,
        user_role: props.filters.user_role,
        parent_search: props.filters.parent_search,
        log_search: props.filters.log_search,
        log_module: props.filters.log_module,
        log_action: props.filters.log_action,
        ...(props.filters.workshop_id ? { workshop_id: props.filters.workshop_id } : {}),
        ...(props.filters.session_id ? { session_id: props.filters.session_id } : {}),
        ...overrides,
    };

    const cleaned: Record<string, string | number> = {};
    for (const [key, value] of Object.entries(query)) {
        if (value !== '' && value !== 'all' && value !== null && value !== undefined) {
            cleaned[key] = value;
        }
    }

    router.get(adminDashboard.url(), cleaned, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

watch(searchQuery, () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        visitDashboard({ enrollments_page: 1 });
    }, 250);
});

watch([stageFilter, groupFilter], () => {
    visitDashboard({ enrollments_page: 1 });
});

const pipelineTotal = computed(() =>
    Math.max(1, props.kpis.pipeline.stage_1 + props.kpis.pipeline.stage_2 + props.kpis.pipeline.stage_3),
);

function formatPeso(amount: number): string {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);
}

const breadcrumbs = computed<PortalBreadcrumb[]>(() => {
    const active = tabs.value.find((t) => t.id === activeTab.value);

    return [
        { label: 'Admin Portal' },
        { label: active?.label ?? 'Overview' },
    ];
});
</script>

<template>
    <Head title="Teacher Jacq Admin Portal" />

    <JoyfulPortalShell :breadcrumbs="breadcrumbs">
        <template #sidebar>
            <nav aria-label="Admin portal navigation" class="space-y-1.5">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition"
                    :class="
                        activeTab === tab.id
                            ? 'bg-[#E6F7F7] font-semibold text-[#0EA5A4]'
                            : 'text-[#334155] hover:bg-[#F4F8FB] hover:text-[#1A3668]'
                    "
                    @click="activeTab = tab.id"
                >
                    <span class="flex min-w-0 items-center gap-3">
                        <component
                            :is="tab.icon"
                            class="h-4 w-4 shrink-0"
                            :class="activeTab === tab.id ? 'text-[#0EA5A4]' : 'text-[#64748B]'"
                        />
                        <span class="truncate">{{ tab.label }}</span>
                    </span>
                    <span
                        v-if="tab.id === 'reviews' && kpis.pending_reviews > 0"
                        class="shrink-0 rounded-full bg-[#E93578] px-2 py-0.5 text-[11px] font-semibold text-white"
                    >
                        {{ kpis.pending_reviews }}
                    </span>
                </button>

                <div class="space-y-1.5 border-t border-[#E2ECF4] pt-3">
                    <Link
                        :href="dashboard()"
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#E93578] transition hover:bg-[#FFF0F6]"
                    >
                        <FileText class="h-4 w-4 shrink-0 text-[#E93578]" />
                        <span>Parent / Customer View</span>
                    </Link>

                    <Link
                        :href="editProfile()"
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#334155] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                    >
                        <User class="h-4 w-4 shrink-0 text-[#64748B]" />
                        <span>My Account</span>
                    </Link>
                </div>
            </nav>
        </template>

        <div class="flex flex-col gap-6 pb-8">
            <div
                v-if="flashStatus"
                class="rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm font-medium text-[#065F46]"
            >
                {{ flashStatus }}
            </div>

            <!-- Joyful Pastel Hero Banner -->
            <div
                class="relative overflow-hidden rounded-3xl border border-[#E2ECF4] bg-gradient-to-r from-[#FFF0F6] via-[#F7F6FD] to-[#EBF6FD] p-6 shadow-xs sm:p-8"
            >
                <div class="grid items-center gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <span
                            class="inline-flex items-center rounded-full bg-[#FDE4EE] px-3.5 py-1 text-[11px] font-bold tracking-wider text-[#E93578] uppercase"
                        >
                            Teacher Jacq · Admin Workspace
                        </span>

                        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-[#1A3668] sm:text-3xl lg:text-4xl">
                            Parent Workshops &amp; Cohort Management
                        </h1>

                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-[#475569] sm:text-sm">
                            <span class="inline-flex items-center gap-1.5">
                                <Video class="h-4 w-4 text-[#0EA5A4]" />
                                Online via Zoom
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Calendar class="h-4 w-4 text-[#0EA5A4]" />
                                {{ kpis.active_cohorts }} Active Cohorts
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <UserCheck class="h-4 w-4 text-[#0EA5A4]" />
                                With Teacher Jacq
                            </span>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-3">
                            <Link
                                :href="dashboard()"
                                class="inline-flex items-center gap-2 rounded-full bg-[#E93578] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667] sm:text-sm"
                            >
                                <span>Open Parent / Customer View</span>
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                            <button
                                v-if="kpis.pending_reviews > 0"
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full border border-[#D8E5F0] bg-white px-5 py-2.5 text-xs font-semibold text-[#1A3668] shadow-xs transition hover:bg-[#F8FAFC] sm:text-sm"
                                @click="activeTab = 'reviews'"
                            >
                                <span>Review {{ kpis.pending_reviews }} Pending Screening{{ kpis.pending_reviews > 1 ? 's' : '' }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <JoyfulDashboardBannerIllustration />
                    </div>
                </div>
            </div>

            <!-- Overview Tab -->
            <div v-if="activeTab === 'overview'" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#64748B] uppercase">
                            <span>Active Enrollments</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#E6FFFA] text-[#0EA5A4]">
                                <Users class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-extrabold text-[#1A3668]">
                            {{ kpis.active_enrollments }}
                        </p>
                        <span class="mt-2 inline-block rounded-full bg-[#D1FAE5] px-2.5 py-0.5 text-[11px] font-semibold text-[#065F46]">
                            Registered Families
                        </span>
                    </div>

                    <div class="rounded-2xl border border-[#F9C6D9] bg-[#FFF5F8] p-5 shadow-xs">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#9D174D] uppercase">
                            <span>Screening Queue</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#FDE4EE] text-[#E93578]">
                                <ClipboardCheck class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-extrabold text-[#E93578]">
                            {{ kpis.pending_reviews }}
                        </p>
                        <button
                            type="button"
                            class="mt-2 inline-flex items-center gap-1 rounded-full bg-[#E93578] px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-[#D42667]"
                            @click="activeTab = 'reviews'"
                        >
                            Review Queue
                            <ArrowRight class="h-3 w-3" />
                        </button>
                    </div>

                    <div class="rounded-2xl border border-[#DCE7F0] bg-[#F8FAFC] p-5 shadow-xs">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#64748B] uppercase">
                            <span>Active Cohorts</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#E2ECF4] text-[#475569]">
                                <Layers class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-extrabold text-[#1A3668]">
                            {{ kpis.active_cohorts }}
                        </p>
                        <span class="mt-2 inline-block rounded-full bg-[#E2ECF4] px-2.5 py-0.5 text-[11px] font-semibold text-[#475569]">
                            Matched Groups
                        </span>
                    </div>

                    <div class="rounded-2xl border border-[#DCE7F0] bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#64748B] uppercase">
                            <span>Total Revenue</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#E6FFFA] text-[#0EA5A4]">
                                <DollarSign class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-extrabold text-[#1A3668]">
                            {{ formatPeso(kpis.total_revenue) }}
                        </p>
                        <span class="mt-2 inline-block rounded-full bg-[#E0F2FE] px-2.5 py-0.5 text-[11px] font-semibold text-[#0369A1]">
                            Confirmed Orders
                        </span>
                    </div>
                </div>

                <!-- Pipeline Breakdown Bar -->
                <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-[#1A3668]">3-Stage Onboarding Pipeline</h2>
                    <div class="mt-4 flex h-4 overflow-hidden rounded-full bg-[#F1F5F9]">
                        <div
                            class="bg-[#F472B6] transition-all"
                            :style="{ width: `${(kpis.pipeline.stage_1 / pipelineTotal) * 100}%` }"
                        />
                        <div
                            class="bg-[#FBBF24] transition-all"
                            :style="{ width: `${(kpis.pipeline.stage_2 / pipelineTotal) * 100}%` }"
                        />
                        <div
                            class="bg-[#0EA5A4] transition-all"
                            :style="{ width: `${(kpis.pipeline.stage_3 / pipelineTotal) * 100}%` }"
                        />
                    </div>
                    <div class="mt-3 flex flex-wrap gap-6 text-xs font-medium text-[#475569]">
                        <span>Stage 1 (Pending Form): {{ kpis.pipeline.stage_1 }}</span>
                        <span>Stage 2 (Under Review): {{ kpis.pipeline.stage_2 }}</span>
                        <span>Stage 3 (Group Assigned): {{ kpis.pipeline.stage_3 }}</span>
                    </div>
                </div>

                <!-- Action Required Review Queue -->
                <div class="rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-[#1A3668]">Action Required · Screening Review Queue</h2>
                    <div v-if="pendingReviewQueue.length > 0" class="mt-4 space-y-3">
                        <div
                            v-for="item in pendingReviewQueue"
                            :key="item.id"
                            class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#DCE7F0] bg-[#F8FAFC] px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-semibold text-[#1A3668]">{{ item.user_name }}</p>
                            <p class="text-xs text-[#52635E]">
                                {{ item.workshop_title }} · Submitted {{ item.screening_submitted_at }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                            @click="reviewingEnrollment = item"
                        >
                            Review &amp; Assign Group
                        </button>
                    </div>
                </div>
                <p v-else class="mt-3 text-sm text-[#475569]">
                    All submitted screening forms have been reviewed.
                </p>
            </div>
        </div>

        <!-- 2. Registrations & Screening Review Tab -->
        <div v-else-if="activeTab === 'reviews'" class="space-y-4">
            <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#DCE7F0] bg-white p-4">
                <div class="relative flex-1">
                    <Search class="absolute top-2.5 left-3 h-4 w-4 text-[#64748B]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search parent name, email, or workshop..."
                        class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-2 pr-3 pl-9 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    />
                </div>

                <select
                    v-model="stageFilter"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Stages</option>
                    <option value="1">Stage 1 · Pending Form</option>
                    <option value="2">Stage 2 · Under Review</option>
                    <option value="3">Stage 3 · Assigned</option>
                </select>

                <select
                    v-model="groupFilter"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Cohorts</option>
                    <option v-for="g in allGroups" :key="g.id" :value="String(g.id)">
                        {{ g.name }}
                    </option>
                </select>
            </div>

            <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                            <tr>
                                <th class="px-5 py-3">Parent</th>
                                <th class="px-5 py-3">Workshop</th>
                                <th class="px-5 py-3">Stage</th>
                                <th class="px-5 py-3">Assigned Group</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2ECF4]">
                            <tr v-for="item in enrollments.data" :key="item.id" class="transition hover:bg-[#F4F8FB]/60">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-[#1A3668]">{{ item.user_name }}</p>
                                    <p class="text-xs text-[#64748B]">{{ item.user_email }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-[#475569]">{{ item.workshop_title }}</td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            item.onboarding_stage === 1
                                                ? 'bg-[#FDF2F7] text-[#E93578]'
                                                : item.onboarding_stage === 2
                                                  ? 'bg-amber-100 text-amber-800'
                                                  : 'bg-[#E6F7F7] text-[#0EA5A4]'
                                        "
                                    >
                                        Stage {{ item.onboarding_stage }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs font-medium text-[#0EA5A4]">
                                    {{
                                        item.is_recorded_seminar
                                            ? 'Auto-Enrolled (Recorded)'
                                            : (item.group_name ?? 'Not assigned')
                                    }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button
                                        type="button"
                                        class="rounded-full border border-[#DCE7F0] bg-[#E6F7F7] px-3.5 py-1.5 text-xs font-semibold text-[#0EA5A4] transition hover:bg-[#0EA5A4] hover:text-white"
                                        @click="reviewingEnrollment = item"
                                    >
                                        Inspect
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <AdminPagination
                    :current-page="enrollments.current_page"
                    :last-page="enrollments.last_page"
                    :from="enrollments.from"
                    :to="enrollments.to"
                    :total="enrollments.total"
                    item-label="registrations"
                    @change="visitDashboard({ enrollments_page: $event })"
                />
            </div>
        </div>

        <!-- 3. Workshops, Cohorts & Sessions Tab -->
        <AdminWorkshopsManager
            v-else-if="activeTab === 'workshops'"
            :workshops="workshops"
            :session-overview="session_overview"
            :permissions="permissions.workshops"
            :material-permissions="permissions.materials"
            :can-inspect="permissions.reviews.read"
            @inspect="reviewingEnrollment = $event"
            @navigate="visitDashboard"
        />

        <!-- 4. Materials & Recordings Tab -->
        <AdminMaterialsManager
            v-else-if="activeTab === 'materials'"
            :workshops="workshops"
            :materials="materials"
            :free-resources="free_resources"
            :permissions="permissions.materials"
            :initial-workshop-filter="filters.material_workshop"
            :initial-search="filters.material_search"
            @navigate="visitDashboard"
        />

        <!-- 5. Orders & Payments Tab -->
        <AdminOrdersManager
            v-else-if="activeTab === 'orders'"
            :orders="orders"
            :payment-control="payment_control"
            :can-verify="permissions.orders.update"
            :initial-search="filters.order_search"
            :initial-status="filters.order_status"
            @navigate="visitDashboard"
        />

        <!-- 6. Screening Form Builder Tab -->
        <AdminFormBuilder
            v-else-if="activeTab === 'forms'"
            :workshops="workshops"
            :permissions="permissions.forms"
        />

        <!-- 7. Parent Access & Password Reset Tab -->
        <AdminParentAccess
            v-else-if="activeTab === 'parent_access'"
            :parents="parent_accounts"
            :can-update="permissions.parent_access.update"
            :initial-search="filters.parent_search"
            @navigate="visitDashboard"
        />

        <!-- 8. Social Media Links Tab -->
        <AdminSocialLinksManager
            v-else-if="activeTab === 'social_links'"
            :social-links="social_links"
            :permissions="permissions.social_links"
        />

        <!-- 9. Frequently Asked Questions Tab -->
        <AdminFaqManager
            v-else-if="activeTab === 'faqs'"
            :faqs="faqs"
            :permissions="permissions.faqs"
        />

        <!-- 10. Users & Co-Admin Access Tab -->
        <AdminUsersManager
            v-else-if="activeTab === 'users'"
            :users="users"
            :permissions="permissions.users"
            :is-super-admin="is_super_admin"
            :initial-search="filters.user_search"
            :initial-role="filters.user_role"
            @navigate="visitDashboard"
        />

        <!-- 8. Activity Logs Tab -->
        <AdminActivityLogs
            v-else-if="activeTab === 'activity_logs'"
            :logs="activity_logs"
            :initial-search="filters.log_search"
            :initial-module="filters.log_module"
            :initial-action="filters.log_action"
            @navigate="visitDashboard"
        />

        <!-- 9. Super-Admin Database Control Tab -->
        <AdminDatabaseControl
            v-else-if="activeTab === 'database_control' && is_super_admin"
            :tables="database_tables"
        />

            <AdminReviewDrawer
                :enrollment="reviewingEnrollment"
                :groups="allGroups"
                :can-assign="permissions.reviews.update"
                @close="reviewingEnrollment = null"
            />
        </div>
    </JoyfulPortalShell>
</template>
