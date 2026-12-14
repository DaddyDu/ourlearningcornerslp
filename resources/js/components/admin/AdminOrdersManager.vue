<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, CreditCard, QrCode, Search, Trash2, Upload } from '@lucide/vue';
import { ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import InputError from '@/components/InputError.vue';
import { verify } from '@/routes/admin/orders';
import { update as updatePaymentControl } from '@/routes/admin/payment-control';
import type { AdminOrderItem, AdminPaymentControl, PaginatedData } from '@/types/admin';

const props = defineProps<{
    orders: PaginatedData<AdminOrderItem>;
    paymentControl: AdminPaymentControl;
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

const controlForm = useForm({
    mode: props.paymentControl.mode,
    qr_label: props.paymentControl.qr_label ?? '',
    qr_account_name: props.paymentControl.qr_account_name ?? '',
    qr_account_number: props.paymentControl.qr_account_number ?? '',
    qr_instructions: props.paymentControl.qr_instructions ?? '',
    qr_image: null as File | null,
    remove_qr_image: false,
});

const qrPreviewUrl = ref<string | null>(props.paymentControl.qr_image_url);

watch(
    () => props.paymentControl,
    (next) => {
        controlForm.mode = next.mode;
        controlForm.qr_label = next.qr_label ?? '';
        controlForm.qr_account_name = next.qr_account_name ?? '';
        controlForm.qr_account_number = next.qr_account_number ?? '';
        controlForm.qr_instructions = next.qr_instructions ?? '';
        controlForm.qr_image = null;
        controlForm.remove_qr_image = false;
        qrPreviewUrl.value = next.qr_image_url;
    },
);

function handleQrFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    controlForm.qr_image = file;
    controlForm.remove_qr_image = false;

    if (file) {
        qrPreviewUrl.value = URL.createObjectURL(file);
    }
}

function removeQrImage(): void {
    controlForm.qr_image = null;
    controlForm.remove_qr_image = true;
    qrPreviewUrl.value = null;
}

function savePaymentControl(): void {
    controlForm.post(updatePaymentControl.url(), {
        preserveScroll: true,
        forceFormData: true,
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
    <div class="space-y-6">
        <!-- Payment Control Switcher -->
        <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-4">
                <div>
                    <h2 class="text-lg font-bold text-[#1A3668]">Payment Control</h2>
                    <p class="text-xs text-[#475569]">
                        Switch between Manual QR payment (with admin validation) and the PayMongo payment gateway.
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                    :class="
                        controlForm.mode === 'qr_manual'
                            ? 'bg-[#FDF2F7] text-[#E93578]'
                            : 'bg-[#E6F7F7] text-[#0EA5A4]'
                    "
                >
                    <QrCode v-if="controlForm.mode === 'qr_manual'" class="h-3.5 w-3.5" />
                    <CreditCard v-else class="h-3.5 w-3.5" />
                    {{ controlForm.mode === 'qr_manual' ? 'Option 1: Manual QR + Admin Validation' : 'Option 2: Third-Party Gateway (PayMongo)' }}
                </span>
            </div>

            <form class="space-y-5 p-6" @submit.prevent="savePaymentControl">
                <div class="grid gap-4 md:grid-cols-2">
                    <button
                        type="button"
                        :disabled="canVerify === false"
                        class="flex items-start gap-3.5 rounded-2xl border p-4 text-left transition"
                        :class="
                            controlForm.mode === 'qr_manual'
                                ? 'border-[#0EA5A4] bg-[#E6F7F7]/50 ring-2 ring-[#0EA5A4]/20'
                                : 'border-[#DCE7F0] bg-[#F4F8FB] hover:border-[#0EA5A4]/60'
                        "
                        @click="controlForm.mode = 'qr_manual'"
                    >
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                            :class="controlForm.mode === 'qr_manual' ? 'bg-[#0EA5A4] text-white' : 'bg-white text-[#64748B]'"
                        >
                            <QrCode class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[#1A3668]">Option 1: Bank / E-Wallet QR + Admin Validation</p>
                            <p class="mt-1 text-xs leading-relaxed text-[#475569]">
                                Show your uploaded QR code at checkout. Orders stay pending until you click <strong>Validate Payment</strong> below.
                            </p>
                        </div>
                    </button>

                    <button
                        type="button"
                        :disabled="canVerify === false"
                        class="flex items-start gap-3.5 rounded-2xl border p-4 text-left transition"
                        :class="
                            controlForm.mode === 'gateway'
                                ? 'border-[#0EA5A4] bg-[#E6F7F7]/50 ring-2 ring-[#0EA5A4]/20'
                                : 'border-[#DCE7F0] bg-[#F4F8FB] hover:border-[#0EA5A4]/60'
                        "
                        @click="controlForm.mode = 'gateway'"
                    >
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                            :class="controlForm.mode === 'gateway' ? 'bg-[#0EA5A4] text-white' : 'bg-white text-[#64748B]'"
                        >
                            <CreditCard class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[#1A3668]">Option 2: Third-Party Payment Gateway (PayMongo)</p>
                            <p class="mt-1 text-xs leading-relaxed text-[#475569]">
                                Automatically redirect parents to PayMongo (GCash, Maya, QR Ph, Cards) and confirm via webhook/session.
                            </p>
                            <span
                                class="mt-2 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                :class="paymentControl.paymongo_configured ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ paymentControl.paymongo_configured ? 'PayMongo Keys Configured' : 'PayMongo Keys Missing in .env' }}
                            </span>
                        </div>
                    </button>
                </div>

                <!-- QR Upload & Details (shown when Option 1 is selected) -->
                <div
                    v-if="controlForm.mode === 'qr_manual'"
                    class="grid gap-6 rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-5 lg:grid-cols-12"
                >
                    <div class="space-y-3 lg:col-span-4">
                        <label class="block text-xs font-semibold text-[#1A3668]">
                            Payment QR Code Image
                        </label>
                        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#DCE7F0] bg-white p-4 text-center">
                            <img
                                v-if="qrPreviewUrl"
                                :src="qrPreviewUrl"
                                alt="Payment QR Code"
                                class="max-h-48 w-auto rounded-xl object-contain"
                            />
                            <div v-else class="py-6 text-xs text-[#64748B]">
                                <QrCode class="mx-auto mb-2 h-8 w-8 text-[#94A3B8]" />
                                No QR code uploaded yet
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                <label
                                    v-if="canVerify !== false"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-[#0EA5A4] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0D9493]"
                                >
                                    <Upload class="h-3.5 w-3.5" />
                                    <span>{{ qrPreviewUrl ? 'Change QR' : 'Upload QR' }}</span>
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="hidden"
                                        @change="handleQrFileChange"
                                    />
                                </label>
                                <button
                                    v-if="qrPreviewUrl && canVerify !== false"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-100"
                                    @click="removeQrImage"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    <span>Remove</span>
                                </button>
                            </div>
                        </div>
                        <InputError :message="controlForm.errors.qr_image" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                Payment Label (e.g., GCash / BPI QR Ph)
                            </label>
                            <input
                                v-model="controlForm.qr_label"
                                type="text"
                                placeholder="GCash / BPI QR Ph"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError :message="controlForm.errors.qr_label" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                Account Name
                            </label>
                            <input
                                v-model="controlForm.qr_account_name"
                                type="text"
                                placeholder="Our Learning Corner SLP"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError :message="controlForm.errors.qr_account_name" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                Account / Mobile Number
                            </label>
                            <input
                                v-model="controlForm.qr_account_number"
                                type="text"
                                placeholder="0917 123 4567"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError :message="controlForm.errors.qr_account_number" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                Payment Instructions for Parents
                            </label>
                            <textarea
                                v-model="controlForm.qr_instructions"
                                rows="3"
                                placeholder="Scan the QR code, send the exact amount, and wait for our team to validate your payment."
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError :message="controlForm.errors.qr_instructions" />
                        </div>
                    </div>
                </div>

                <div v-if="canVerify !== false" class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="controlForm.processing"
                        class="rounded-full bg-[#E93578] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667] disabled:opacity-60"
                    >
                        {{ controlForm.processing ? 'Saving...' : 'Save Payment Control' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Orders & Payments Table -->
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
                                <span>Validate Payment</span>
                            </button>
                            <span v-else class="text-xs text-[#64748B]">
                                Validated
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
    </div>
</template>
