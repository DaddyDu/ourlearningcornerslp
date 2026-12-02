<script setup lang="ts">
import { Activity, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import type { AdminActivityLogItem, PaginatedData } from '@/types/admin';

const props = defineProps<{
    logs: PaginatedData<AdminActivityLogItem>;
    initialSearch?: string;
    initialModule?: string;
    initialAction?: string;
}>();

const emit = defineEmits<{
    navigate: [params: Record<string, string | number | null>];
}>();

const searchQuery = ref(props.initialSearch ?? '');
const moduleFilter = ref(props.initialModule ?? 'all');
const actionFilter = ref(props.initialAction ?? 'all');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        emit('navigate', { log_search: value.trim(), logs_page: 1 });
    }, 250);
});

watch([moduleFilter, actionFilter], () => {
    emit('navigate', {
        log_module: moduleFilter.value,
        log_action: actionFilter.value,
        logs_page: 1,
    });
});
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
            <div class="flex items-center gap-2.5">
                <Activity class="h-5 w-5 text-[#0EA5A4]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">User &amp; Admin Activity Logs</h2>
                    <p class="text-xs text-[#475569]">
                        Audit trail of logins, registrations, workshop edits, materials, orders, and user access changes.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search user or activity..."
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    />
                </div>
                <select
                    v-model="moduleFilter"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-1.5 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Modules</option>
                    <option value="auth">Auth / Login</option>
                    <option value="reviews">Registrations &amp; Reviews</option>
                    <option value="workshops">Workshops &amp; Sessions</option>
                    <option value="materials">Materials &amp; Recordings</option>
                    <option value="orders">Orders &amp; Payments</option>
                    <option value="forms">Screening Forms</option>
                    <option value="users">Users &amp; Access</option>
                </select>
                <select
                    v-model="actionFilter"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-1.5 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Actions</option>
                    <option value="login">Login</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                    <option value="assigned">Assigned</option>
                    <option value="verified">Verified</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                    <tr>
                        <th class="px-5 py-3">Timestamp</th>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Module</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECF4]">
                    <tr v-for="log in logs.data" :key="log.id" class="transition hover:bg-[#F4F8FB]/60">
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#64748B]">
                            {{ log.created_at ?? '—' }}
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-[#1A3668]">{{ log.user_name }}</p>
                            <p v-if="log.user_email" class="text-xs text-[#64748B]">{{ log.user_email }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full bg-[#F4F8FB] px-2.5 py-0.5 text-xs font-medium text-[#1A3668]">
                                {{ log.module }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="
                                    log.action === 'deleted'
                                        ? 'bg-red-100 text-red-700'
                                        : log.action === 'created' || log.action === 'verified'
                                          ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                          : 'bg-[#FDF2F7] text-[#E93578]'
                                "
                            >
                                {{ log.action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#1A3668]">
                            {{ log.description }}
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-[#64748B]">
                            {{ log.ip_address ?? '—' }}
                        </td>
                    </tr>
                    <tr v-if="logs.data.length === 0">
                        <td colspan="6" class="px-5 py-10 text-center text-xs text-[#64748B]">
                            No activity logs recorded yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AdminPagination
            :current-page="logs.current_page"
            :last-page="logs.last_page"
            :from="logs.from"
            :to="logs.to"
            :total="logs.total"
            item-label="logs"
            @change="emit('navigate', { logs_page: $event })"
        />
    </div>
</template>
