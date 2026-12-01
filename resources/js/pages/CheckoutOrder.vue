<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Clock } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import Navbar from '@/components/public/Navbar.vue';
import { dashboard } from '@/routes';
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

    <div class="min-h-screen bg-[#FDFBF7] text-[#1F2D2B]">
        <Navbar />

        <main class="mx-auto max-w-2xl px-4 py-14 sm:px-6">
            <div class="rounded-3xl border border-[#E8E2D6] bg-white p-7 shadow-sm sm:p-9">
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-2xl"
                        :class="
                            order.status === 'paid'
                                ? 'bg-[#E7F1EE] text-[#2F6F65]'
                                : 'bg-[#FDF3EE] text-[#D96B43]'
                        "
                    >
                        <CheckCircle2 v-if="order.status === 'paid'" class="h-6 w-6" />
                        <Clock v-else class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-[#5A6D68] uppercase">
                            Order Reference · {{ order.reference_number }}
                        </p>
                        <h1 class="text-2xl font-bold text-[#1F2D2B]">
                            {{ order.status === 'paid' ? 'Payment Confirmed' : 'Complete Your Payment' }}
                        </h1>
                    </div>
                </div>

                <div class="mt-6 space-y-3 rounded-2xl bg-[#F7F3EA] p-5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#52635E]">Workshop</span>
                        <span class="font-semibold text-[#1F2D2B]">{{ order.workshop.title }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#52635E]">Payment Method</span>
                        <span class="font-medium uppercase">{{ order.payment_method.replace('_', ' ') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#52635E]">Amount</span>
                        <span class="text-base font-bold text-[#1F2D2B]">{{ formatPeso(order.amount) }}</span>
                    </div>
                </div>

                <div
                    v-if="order.status !== 'paid'"
                    class="mt-6 space-y-5"
                >
                    <div
                        v-if="paymongoStatus === 'cancelled'"
                        class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800"
                    >
                        Payment was cancelled on PayMongo. Click below whenever you are ready to complete your payment.
                    </div>

                    <p class="text-sm leading-relaxed text-[#52635E]">
                        {{ instructions.instructions }}
                    </p>

                    <div
                        v-if="!paymongoEnabled"
                        class="rounded-2xl border border-[#D4E3DE] bg-[#E7F1EE]/50 p-4 text-xs text-[#24584F]"
                    >
                        PayMongo keys are not configured in this environment yet. Use the button below to simulate gateway confirmation and unlock Stage 1.
                    </div>

                    <InputError :message="(verifyForm.errors as Record<string, string>).payment" />

                    <button
                        type="button"
                        :disabled="verifyForm.processing"
                        class="w-full rounded-full bg-[#D96B43] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#C35A34] disabled:opacity-60"
                        @click="verifyPayment"
                    >
                        <template v-if="paymongoEnabled">
                            {{ verifyForm.processing ? 'Connecting to PayMongo...' : 'Proceed to PayMongo Checkout' }}
                        </template>
                        <template v-else>
                            {{ verifyForm.processing ? 'Verifying Payment...' : 'Simulate / Verify Payment & Enter Portal' }}
                        </template>
                    </button>
                </div>

                <div v-else class="mt-6">
                    <Link
                        :href="dashboard()"
                        class="inline-flex w-full items-center justify-center rounded-full bg-[#2F6F65] px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-[#24584F]"
                    >
                        Go to Parent Portal
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>
