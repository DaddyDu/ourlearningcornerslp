<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ShieldCheck, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { store as checkoutStore, show as checkoutShow } from '@/routes/checkout';
import type { PaymentMethodOption, PublicWorkshop } from '@/types/workshop';
import termsPdf from '../../../assets/terms_and_condition/Our_Learning_Corner_Recorded_Seminars_Terms_and_Conditions.pdf';

const props = defineProps<{
    workshop: PublicWorkshop | null;
    paymentMethods: PaymentMethodOption[];
    paymongoEnabled?: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const form = useForm({
    workshop_id: props.workshop?.id ?? 0,
    payment_method: 'gcash',
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    terms_accepted: false,
});

watch(
    () => props.workshop,
    (workshop) => {
        if (workshop) {
            form.workshop_id = workshop.id;
            form.terms_accepted = false;
            form.clearErrors();
        }
    },
    { immediate: true },
);

function submit(): void {
    form.post(checkoutStore.url(), {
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
    <Teleport to="body">
        <div
            v-if="workshop"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1A3668]/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="checkout-modal-title"
        >
            <div
                class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-3xl border border-[#DCE7F0] bg-[#F4F8FB] p-6 shadow-2xl sm:p-8"
            >
                <button
                    type="button"
                    class="absolute top-5 right-5 rounded-full border border-[#DCE7F0] bg-white p-2 text-[#64748B] hover:text-[#1A3668]"
                    aria-label="Close checkout"
                    @click="emit('close')"
                >
                    <X class="h-4 w-4" />
                </button>

                <span
                    class="inline-flex items-center rounded-full bg-[#E6F7F7] px-3 py-1 text-xs font-semibold text-[#0EA5A4]"
                >
                    Step 1 of 3 · Register &amp; Pay
                </span>

                <h2
                    id="checkout-modal-title"
                    class="mt-3 text-2xl font-bold tracking-tight text-[#1A3668]"
                >
                    {{ workshop.title }}
                </h2>
                <p class="mt-1 text-sm text-[#475569]">
                    Program fee:
                    <strong class="text-[#1A3668]">{{ formatPeso(workshop.price) }}</strong>
                    · Includes {{ workshop.recording_access_days }}-day replay access
                </p>

                <form class="mt-6 space-y-5" @submit.prevent="submit">
                    <div
                        v-if="user"
                        class="rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-sm text-[#1A3668]"
                    >
                        Enrolling as <strong>{{ user.name }}</strong> ({{ user.email }})
                    </div>

                    <div v-else class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                                    Parent / Caregiver Name
                                </label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Maria Santos"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.name" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                                    Mobile Number (Optional)
                                </label>
                                <input
                                    v-model="form.phone"
                                    type="text"
                                    placeholder="+63 917 000 0000"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.phone" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                                Email Address
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="parent@example.com"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="form.errors.email" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                                    Create Portal Password
                                </label>
                                <input
                                    v-model="form.password"
                                    type="password"
                                    required
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.password" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#1A3668]">
                                    Confirm Password
                                </label>
                                <input
                                    v-model="form.password_confirmation"
                                    type="password"
                                    required
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-[#1A3668]">
                                Select Payment Method
                            </label>
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-[#E6F7F7] px-2.5 py-0.5 text-[10px] font-semibold text-[#0EA5A4]"
                            >
                                <ShieldCheck class="h-3 w-3" />
                                Secured by PayMongo
                            </span>
                        </div>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <label
                                v-for="method in paymentMethods"
                                :key="method.value"
                                class="flex cursor-pointer items-start gap-3 rounded-2xl border p-3.5 transition"
                                :class="
                                    form.payment_method === method.value
                                        ? 'border-[#0EA5A4] bg-[#E6F7F7]/60'
                                        : 'border-[#DCE7F0] bg-white hover:border-[#0EA5A4]/50'
                                "
                            >
                                <input
                                    v-model="form.payment_method"
                                    type="radio"
                                    :value="method.value"
                                    class="mt-1 accent-[#0EA5A4]"
                                />
                                <span>
                                    <span class="block text-sm font-semibold text-[#1A3668]">
                                        {{ method.label }}
                                    </span>
                                    <span class="block text-xs text-[#64748B]">
                                        {{ method.description }}
                                    </span>
                                </span>
                            </label>
                        </div>
                        <InputError class="mt-1" :message="form.errors.payment_method" />
                    </div>

                    <div class="space-y-1">
                        <label class="flex items-start gap-2.5 text-xs text-[#475569]">
                            <input
                                v-model="form.terms_accepted"
                                type="checkbox"
                                required
                                class="mt-0.5 accent-[#0EA5A4]"
                            />
                            <span>
                                I have read and agree to the
                                <a
                                    :href="termsPdf"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-[#0EA5A4] underline underline-offset-2 hover:text-[#0B8382]"
                                >
                                    Terms and Conditions
                                </a>.
                            </span>
                        </label>
                        <InputError :message="form.errors.terms_accepted" />
                    </div>

                    <InputError :message="form.errors.workshop_id" />

                    <div
                        class="flex items-center gap-2 rounded-2xl bg-[#EBF6FD] px-4 py-3 text-xs text-[#475569]"
                    >
                        <ShieldCheck class="h-4 w-4 shrink-0 text-[#0EA5A4]" />
                        <span>
                            {{
                                paymongoEnabled
                                    ? 'You will be redirected to PayMongo to complete your payment securely. After payment, your Parent Portal opens immediately for Stage 1 screening.'
                                    : 'After payment confirmation, your Parent Portal opens immediately for Stage 1 screening.'
                            }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <Link
                            :href="checkoutShow(workshop.slug)"
                            class="text-xs font-medium text-[#0EA5A4] underline underline-offset-4"
                        >
                            Open full checkout page
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-full bg-[#E93578] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                        >
                            <template v-if="paymongoEnabled">
                                {{ form.processing ? 'Connecting to PayMongo...' : 'Continue to PayMongo' }}
                            </template>
                            <template v-else>
                                {{ form.processing ? 'Creating Order...' : 'Proceed to Payment' }}
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
