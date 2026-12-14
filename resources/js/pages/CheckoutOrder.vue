<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Clock, QrCode } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import Navbar from '@/components/public/Navbar.vue';
import { dashboard, home } from '@/routes';
import { verify } from '@/routes/checkout';

const props = defineProps<{
    order: {
        id: number;
        reference_number: string;
        amount: number;
        currency: string;
        payment_method: string;
        status: string;
        paid_at: string | null;
        has_enrollment: boolean;
        workshop: {
            title: string;
            slug: string;
            category: string;
            recording_access_days: number;
        };
    };
    instructions: {
        reference_number: string;
        amount: string;
        currency: string;
        payment_method: string;
        instructions: string;
    };
    paymentMode?: 'gateway' | 'qr_manual';
    qrPayment?: {
        label: string | null;
        account_name: string | null;
        account_number: string | null;
        instructions: string | null;
        image_url: string | null;
    } | null;
    paymongoEnabled?: boolean;
    paymongoStatus?: string | null;
}>();

const verifyForm = useForm({});

function verifyPayment(): void {
    verifyForm.post(verify.url(props.order.id));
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
    <Head :title="`Order ${order.reference_number}`" />

    <div class="min-h-screen bg-[#F4F8FB] text-[#1A3668]">
        <Navbar />

        <main class="mx-auto max-w-2xl px-4 py-14 sm:px-6">
            <div class="rounded-3xl border border-[#DCE7F0] bg-white p-7 shadow-sm sm:p-9">
                <!-- 3-Step Indicator -->
                <div class="mb-6 flex flex-wrap items-center justify-center gap-2 text-xs font-semibold">
                    <span class="inline-flex items-center gap-2 text-[#0EA5A4]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#E6F7F7] text-[#0EA5A4]">✓</span>
                        Registration
                    </span>
                    <span class="h-px w-8 bg-[#0EA5A4]/40" />
                    <span
                        class="inline-flex items-center gap-2"
                        :class="order.status === 'paid' ? 'text-[#0EA5A4]' : 'text-[#0EA5A4]'"
                    >
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full"
                            :class="order.status === 'paid' ? 'bg-[#E6F7F7] text-[#0EA5A4]' : 'bg-[#0EA5A4] text-white'"
                        >
                            {{ order.status === 'paid' ? '✓' : '2' }}
                        </span>
                        Payment
                    </span>
                    <span class="h-px w-8 bg-[#DCE7F0]" />
                    <span
                        class="inline-flex items-center gap-2"
                        :class="order.status === 'paid' ? 'text-[#0EA5A4]' : 'text-[#94A3B8]'"
                    >
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full"
                            :class="order.status === 'paid' ? 'bg-[#0EA5A4] text-white' : 'bg-[#E2ECF4] text-[#64748B]'"
                        >
                            3
                        </span>
                        Confirmation
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-2xl"
                        :class="
                            order.status === 'paid'
                                ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                : 'bg-[#FDF2F7] text-[#E93578]'
                        "
                    >
                        <CheckCircle2 v-if="order.status === 'paid'" class="h-6 w-6" />
                        <Clock v-else class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-[#64748B] uppercase">
                            Order Reference · {{ order.reference_number }}
                        </p>
                        <h1 class="text-2xl font-bold text-[#1A3668]">
                            {{ order.status === 'paid' ? 'Payment Confirmed' : 'Complete Your Payment' }}
                        </h1>
                    </div>
                </div>

                <div class="mt-6 space-y-3 rounded-2xl border border-[#E2ECF4] bg-[#F4F8FB] p-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-[#475569]">Workshop</span>
                        <span class="text-right font-semibold text-[#1A3668]">{{ order.workshop.title }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-[#475569]">Payment Method</span>
                        <span class="font-medium text-[#1A3668] uppercase">
                            {{ paymentMode === 'qr_manual' ? (qrPayment?.label || 'QR Payment') : order.payment_method.replace('_', ' ') }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-[#DCE7F0] pt-3">
                        <span class="font-semibold text-[#475569]">Amount</span>
                        <span class="text-base font-extrabold text-[#1A3668]">{{ formatPeso(order.amount) }}</span>
                    </div>
                </div>

                <div
                    v-if="order.status !== 'paid'"
                    class="mt-6 space-y-5"
                >
                    <template v-if="paymentMode === 'qr_manual'">
                        <div class="rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-5 text-center">
                            <p class="text-xs font-bold tracking-wider text-[#0EA5A4] uppercase">
                                {{ qrPayment?.label || 'Scan QR Code to Pay' }}
                            </p>

                            <div v-if="qrPayment?.image_url" class="mt-4 flex justify-center">
                                <img
                                    :src="qrPayment.image_url"
                                    alt="Payment QR Code"
                                    class="max-h-72 w-auto rounded-2xl border border-[#DCE7F0] bg-white p-2 shadow-xs"
                                />
                            </div>
                            <div
                                v-else
                                class="mx-auto mt-4 flex max-w-xs flex-col items-center rounded-2xl border border-dashed border-[#DCE7F0] bg-white p-6 text-xs text-[#64748B]"
                            >
                                <QrCode class="mb-2 h-8 w-8 text-[#94A3B8]" />
                                Payment QR image has not been uploaded yet. Please check back or contact support.
                            </div>

                            <div
                                v-if="qrPayment?.account_name || qrPayment?.account_number"
                                class="mt-4 space-y-1 text-xs text-[#475569]"
                            >
                                <p v-if="qrPayment.account_name">
                                    Account Name: <span class="font-semibold text-[#1A3668]">{{ qrPayment.account_name }}</span>
                                </p>
                                <p v-if="qrPayment.account_number">
                                    Account Number: <span class="font-mono font-semibold text-[#1A3668]">{{ qrPayment.account_number }}</span>
                                </p>
                            </div>
                        </div>

                        <p class="text-sm leading-relaxed text-[#475569]">
                            {{ instructions.instructions }}
                        </p>

                        <div class="rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-xs leading-relaxed text-[#1A3668]">
                            <p class="font-semibold text-[#0EA5A4]">Awaiting Admin Validation</p>
                            <p class="mt-1 text-[#475569]">
                                Once you have completed the transfer, our team will validate your payment for reference
                                <span class="font-mono font-semibold text-[#1A3668]">{{ order.reference_number }}</span>. You will receive an email confirmation as soon as your access is unlocked.
                            </p>
                        </div>

                        <Link
                            :href="home()"
                            class="inline-flex w-full items-center justify-center rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                        >
                            Back to Workshops
                        </Link>
                    </template>

                    <template v-else>
                        <div
                            v-if="paymongoStatus === 'cancelled'"
                            class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800"
                        >
                            Payment was cancelled on PayMongo. Click below whenever you are ready to complete your payment.
                        </div>

                        <p class="text-sm leading-relaxed text-[#475569]">
                            {{ instructions.instructions }}
                        </p>

                        <div
                            v-if="!paymongoEnabled"
                            class="rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-xs text-[#0EA5A4]"
                        >
                            PayMongo keys are not configured in this environment yet. Use the button below to simulate gateway confirmation and unlock Stage 1.
                        </div>

                        <InputError :message="(verifyForm.errors as Record<string, string>).payment" />

                        <button
                            type="button"
                            :disabled="verifyForm.processing"
                            class="w-full rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                            @click="verifyPayment"
                        >
                            <template v-if="paymongoEnabled">
                                {{ verifyForm.processing ? 'Connecting to PayMongo...' : 'Proceed to PayMongo Checkout' }}
                            </template>
                            <template v-else>
                                {{ verifyForm.processing ? 'Verifying Payment...' : 'Simulate / Verify Payment & Enter Portal' }}
                            </template>
                        </button>
                    </template>
                </div>

                <div v-else class="mt-6">
                    <Link
                        :href="dashboard()"
                        class="inline-flex w-full items-center justify-center rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                    >
                        Go to Parent Portal
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>
