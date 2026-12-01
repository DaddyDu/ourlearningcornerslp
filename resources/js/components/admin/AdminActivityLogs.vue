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
    <div class="overflow-hidden rounded-3xl border border-[#E8E2D6] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#F0EBE1] px-6 py-5">
            <div class="flex items-center gap-2.5">
                <Activity class="h-5 w-5 text-[#2F6F65]" />
                <div>
                    <h2 class="text-lg font-bold text-[#1F2D2B]">User &amp; Admin Activity Logs</h2>
                    <p class="text-xs text-[#52635E]">
                        Audit trail of logins, registrations, workshop edits, materials, orders, and user access changes.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#7A8884]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search user or activity..."
                        class="rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] py-1.5 pr-3 pl-8 text-xs focus:border-[#2F6F65] focus:outline-none"
                    />
                </div>
                <select
                    v-model="moduleFilter"
                    class="rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3 py-1.5 text-xs font-medium text-[#1F2D2B]"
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
                    class="rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3 py-1.5 text-xs font-medium text-[#1F2D2B]"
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
                <thead class="border-b border-[#F0EBE1] bg-[#F7F3EA]/70 text-xs font-semibold text-[#5A6D68] uppercase">
                    <tr>
                        <th class="px-5 py-3">Timestamp</th>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Module</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0EBE1]">
                    <tr v-for="log in logs.data" :key="log.id">
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#6B7B76]">
                            {{ log.created_at ?? '—' }}
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-[#1F2D2B]">{{ log.user_name }}</p>
                            <p v-if="log.user_email" class="text-xs text-[#6B7B76]">{{ log.user_email }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full bg-[#F1F5F9] px-2.5 py-0.5 text-xs font-medium text-[#334155]">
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
                                          ? 'bg-emerald-100 text-emerald-800'
                                          : 'bg-[#E7F1EE] text-[#2F6F65]'
                                "
                            >
                                {{ log.action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#1F2D2B]">
                            {{ log.description }}
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-[#6B7B76]">
                            {{ log.ip_address ?? '—' }}
                        </td>
                    </tr>
                    <tr v-if="logs.data.length === 0">
                        <td colspan="6" class="px-5 py-10 text-center text-xs text-[#6B7B76]">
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
