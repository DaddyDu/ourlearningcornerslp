<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, Clock, QrCode, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { verify } from '@/routes/checkout';
import type { OrderPopupPayload } from '@/types/workshop';

const props = defineProps<{
    orderPopup: OrderPopupPayload | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const verifyForm = useForm({});

function verifyPayment(): void {
    if (!props.orderPopup) {
        return;
    }

    verifyForm.post(verify.url(props.orderPopup.order.id));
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
    <Teleport to="body">
        <div
            v-if="orderPopup"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1A3668]/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="order-payment-modal-title"
        >
            <div
                class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-3xl border border-[#DCE7F0] bg-white p-6 text-[#1A3668] shadow-2xl sm:p-8"
            >
                <button
                    type="button"
                    class="absolute top-5 right-5 rounded-full border border-[#DCE7F0] bg-white p-2 text-[#64748B] transition hover:text-[#1A3668]"
                    aria-label="Close payment popup"
                    @click="emit('close')"
                >
                    <X class="h-4 w-4" />
                </button>

                <!-- 3-Step Indicator -->
                <div class="mb-6 flex flex-wrap items-center justify-center gap-2 text-xs font-semibold">
                    <span class="inline-flex items-center gap-1.5 text-[#0EA5A4]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#E6F7F7] text-[#0EA5A4]">✓</span>
                        Registration
                    </span>
                    <span class="h-px w-8 bg-[#0EA5A4]/40" />
                    <span class="inline-flex items-center gap-1.5 text-[#0EA5A4]">
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full"
                            :class="orderPopup.order.status === 'paid' ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-[#0EA5A4] text-white'"
                        >
                            {{ orderPopup.order.status === 'paid' ? '✓' : '2' }}
                        </span>
                        Payment
                    </span>
                    <span class="h-px w-8 bg-[#DCE7F0]" />
                    <span
                        class="inline-flex items-center gap-1.5"
                        :class="orderPopup.order.status === 'paid' ? 'text-[#0EA5A4]' : 'text-[#94A3B8]'"
                    >
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full"
                            :class="orderPopup.order.status === 'paid' ? 'bg-[#0EA5A4] text-white' : 'bg-[#E2ECF4] text-[#64748B]'"
                        >
                            3
                        </span>
                        Confirmation
                    </span>
                </div>

                <!-- Header -->
                <div class="flex items-center gap-3 pr-8">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                        :class="
                            orderPopup.order.status === 'paid'
                                ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                : 'bg-[#FDF2F7] text-[#E93578]'
                        "
                    >
                        <CheckCircle2 v-if="orderPopup.order.status === 'paid'" class="h-6 w-6" />
                        <Clock v-else class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                            Order Reference · {{ orderPopup.order.reference_number }}
                        </p>
                        <h2 id="order-payment-modal-title" class="text-xl font-bold text-[#1A3668] sm:text-2xl">
                            {{ orderPopup.order.status === 'paid' ? 'Payment Confirmed' : 'Complete Your Payment' }}
                        </h2>
                    </div>
                </div>

                <!-- Order Summary Card -->
                <div class="mt-5 space-y-2.5 rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-[#475569]">Workshop</span>
                        <span class="text-right font-semibold text-[#1A3668]">{{ orderPopup.order.workshop.title }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-[#475569]">Payment Method</span>
                        <span class="font-medium text-[#1A3668] uppercase">
                            {{
                                orderPopup.paymentMode === 'qr_manual'
                                    ? (orderPopup.qrPayment?.label || 'QR Payment')
                                    : orderPopup.order.payment_method.replace('_', ' ')
                            }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-[#DCE7F0] pt-2.5">
                        <span class="font-semibold text-[#475569]">Total Amount</span>
                        <span class="text-base font-extrabold text-[#1A3668]">{{ formatPeso(orderPopup.order.amount) }}</span>
                    </div>
                </div>

                <!-- Payment Body -->
                <div v-if="orderPopup.order.status !== 'paid'" class="mt-5 space-y-4">
                    <template v-if="orderPopup.paymentMode === 'qr_manual'">
                        <div class="rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-5 text-center">
                            <p class="text-xs font-bold tracking-wider text-[#0EA5A4] uppercase">
                                {{ orderPopup.qrPayment?.label || 'Scan QR Code to Pay' }}
                            </p>

                            <div v-if="orderPopup.qrPayment?.image_url" class="mt-4 flex justify-center">
                                <img
                                    :src="orderPopup.qrPayment.image_url"
                                    alt="Payment QR Code"
                                    class="max-h-64 w-auto rounded-2xl border border-[#DCE7F0] bg-white p-2 shadow-xs"
                                />
                            </div>
                            <div
                                v-else
                                class="mx-auto mt-4 flex max-w-xs flex-col items-center rounded-2xl border border-dashed border-[#DCE7F0] bg-white p-6 text-xs text-[#64748B]"
                            >
                                <QrCode class="mb-2 h-8 w-8 text-[#94A3B8]" />
                                Payment QR image has not been uploaded yet. Please contact support.
                            </div>

                            <div
                                v-if="orderPopup.qrPayment?.account_name || orderPopup.qrPayment?.account_number"
                                class="mt-4 space-y-1 text-xs text-[#475569]"
                            >
                                <p v-if="orderPopup.qrPayment.account_name">
                                    Account Name: <span class="font-semibold text-[#1A3668]">{{ orderPopup.qrPayment.account_name }}</span>
                                </p>
                                <p v-if="orderPopup.qrPayment.account_number">
                                    Account Number: <span class="font-mono font-semibold text-[#1A3668]">{{ orderPopup.qrPayment.account_number }}</span>
                                </p>
                            </div>
                        </div>

                        <p class="text-sm leading-relaxed text-[#475569]">
                            {{ orderPopup.instructions.instructions }}
                        </p>

                        <div class="rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-xs leading-relaxed text-[#1A3668]">
                            <p class="font-semibold text-[#0EA5A4]">Awaiting Admin Validation</p>
                            <p class="mt-1 text-[#475569]">
                                Once you have completed the transfer, our team will validate your payment for reference
                                <span class="font-mono font-semibold text-[#1A3668]">{{ orderPopup.order.reference_number }}</span>.
                                You will receive an email confirmation as soon as your access is unlocked.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="w-full rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                            @click="emit('close')"
                        >
                            Done &amp; Close
                        </button>
                    </template>

                    <template v-else>
                        <p class="text-sm leading-relaxed text-[#475569]">
                            {{ orderPopup.instructions.instructions }}
                        </p>

                        <div
                            v-if="!orderPopup.paymongoEnabled"
                            class="rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-xs text-[#0EA5A4]"
                        >
                            PayMongo keys are not configured in this environment yet. Use the button below to simulate gateway confirmation.
                        </div>

                        <InputError :message="(verifyForm.errors as Record<string, string>).payment" />

                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <button
                                type="button"
                                :disabled="verifyForm.processing"
                                class="flex-1 rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                                @click="verifyPayment"
                            >
                                <template v-if="orderPopup.paymongoEnabled">
                                    {{ verifyForm.processing ? 'Connecting to PayMongo...' : 'Proceed to PayMongo Checkout' }}
                                </template>
                                <template v-else>
                                    {{ verifyForm.processing ? 'Verifying Payment...' : 'Simulate / Verify Payment' }}
                                </template>
                            </button>
                            <button
                                type="button"
                                class="rounded-full border border-[#DCE7F0] bg-white px-5 py-3.5 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                                @click="emit('close')"
                            >
                                Close
                            </button>
                        </div>
                    </template>
                </div>

                <div v-else class="mt-5">
                    <button
                        type="button"
                        class="w-full rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                        @click="emit('close')"
                    >
                        Done
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
