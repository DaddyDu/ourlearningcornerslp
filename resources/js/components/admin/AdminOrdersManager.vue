<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import { verify } from '@/routes/admin/orders';
import type { AdminOrderItem, PaginatedData } from '@/types/admin';

const props = defineProps<{
    orders: PaginatedData<AdminOrderItem>;
    canVerify?: boolean;
    initialSearch?: string;
    initialStatus?: string;
}>();

const emit = defineEmits<{
    navigate: [params: Record<string, string | number | null>];
}>();

const orderSearch = ref(props.initialSearch ?? '');
const orderStatus = ref(props.initialStatus ?? 'all');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(orderSearch, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        emit('navigate', { order_search: value.trim(), orders_page: 1 });
    }, 250);
});

watch(orderStatus, (value) => {
    emit('navigate', { order_status: value, orders_page: 1 });
});

const verifyForm = useForm({});

function verifyOrder(orderId: number): void {
    verifyForm.post(verify.url(orderId), {
        preserveScroll: true,
    });
}

function formatPeso(amount: number): string {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);
}
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-[#1A3668]">Orders &amp; Payments</h2>
                <p class="text-xs text-[#475569]">
                    Verify pending GCash or bank transfer payments to provision Stage 1 access.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                    <input
                        v-model="orderSearch"
                        type="text"
                        placeholder="Search ref, parent, workshop..."
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    />
                </div>
                <select
                    v-model="orderStatus"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-1.5 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                    <option value="failed">Failed</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Parent</th>
                        <th class="px-5 py-3">Workshop</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECF4]">
                    <tr v-for="order in orders.data" :key="order.id" class="transition hover:bg-[#F4F8FB]/60">
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1A3668]">
                            {{ order.reference_number }}
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-[#1A3668]">{{ order.user_name }}</p>
                            <p class="text-xs text-[#64748B]">{{ order.user_email }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#475569]">{{ order.workshop_title }}</td>
                        <td class="px-5 py-3.5 text-xs uppercase text-[#475569]">
                            {{ order.payment_method.replace('_', ' ') }}
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-[#1A3668]">
                            {{ formatPeso(order.amount) }}
                        </td>
                        <td class="px-5 py-3.5">
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="
                                    order.status === 'paid'
                                        ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                        : 'bg-amber-100 text-amber-800'
                                "
                            >
                                {{ order.status }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <button
                                v-if="(order.status === 'pending' || !order.has_enrollment) && canVerify !== false"
                                type="button"
                                :disabled="verifyForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667] disabled:opacity-60"
                                @click="verifyOrder(order.id)"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                <span>Verify Payment</span>
                            </button>
                            <span v-else class="text-xs text-[#64748B]">
                                Provisioned
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AdminPagination
            :current-page="orders.current_page"
            :last-page="orders.last_page"
            :from="orders.from"
            :to="orders.to"
            :total="orders.total"
            item-label="orders"
            @change="emit('navigate', { orders_page: $event })"
        />
    </div>
</template>
