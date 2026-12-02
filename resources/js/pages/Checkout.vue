<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import Navbar from '@/components/public/Navbar.vue';
import { home } from '@/routes';
import { store as checkoutStore } from '@/routes/checkout';
import type { PaymentMethodOption, PublicWorkshop } from '@/types/workshop';
import termsPdf from '../../assets/terms_and_condition/Our_Learning_Corner_Recorded_Seminars_Terms_and_Conditions.pdf';

const props = defineProps<{
    workshop: PublicWorkshop;
    paymentMethods: PaymentMethodOption[];
    paymongoEnabled?: boolean;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const form = useForm({
    workshop_id: props.workshop.id,
    payment_method: 'gcash',
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    terms_accepted: false,
});

function submit(): void {
    form.post(checkoutStore.url());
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
    <Head :title="`Checkout — ${workshop.title}`" />

    <div class="min-h-screen bg-[#FDFBF7] text-[#1F2D2B]">
        <Navbar />

        <main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <Link
                :href="home()"
                class="inline-flex items-center gap-2 text-sm font-medium text-[#2F6F65] hover:underline"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to Workshops
            </Link>

            <div class="mt-6 grid gap-8 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <div class="rounded-3xl border border-[#E8E2D6] bg-white p-6 shadow-sm sm:p-8">
                        <span
                            class="inline-flex items-center rounded-full bg-[#E7F1EE] px-3 py-1 text-xs font-semibold text-[#2F6F65]"
                        >
                            Step 1 of 3 · Register &amp; Pay
                        </span>
                        <h1 class="mt-3 text-2xl font-bold text-[#1F2D2B]">
                            Complete Your Enrollment
                        </h1>

                        <form class="mt-6 space-y-5" @submit.prevent="submit">
                            <div
                                v-if="user"
                                class="rounded-2xl border border-[#D4E3DE] bg-[#E7F1EE]/60 p-4 text-sm text-[#1F2D2B]"
                            >
                                Enrolling as <strong>{{ user.name }}</strong> ({{ user.email }})
                            </div>

                            <div v-else class="space-y-4">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                            Parent / Caregiver Name
                                        </label>
                                        <input
                                            v-model="form.name"
                                            type="text"
                                            required
                                            class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                        />
                                        <InputError class="mt-1" :message="form.errors.name" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                            Mobile Number (Optional)
                                        </label>
                                        <input
                                            v-model="form.phone"
                                            type="text"
                                            class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                        />
                                        <InputError class="mt-1" :message="form.errors.phone" />
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                        Email Address
                                    </label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        required
                                        class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                    />
                                    <InputError class="mt-1" :message="form.errors.email" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                            Create Portal Password
                                        </label>
                                        <input
                                            v-model="form.password"
                                            type="password"
                                            required
                                            class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                        />
                                        <InputError class="mt-1" :message="form.errors.password" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                            Confirm Password
                                        </label>
                                        <input
                                            v-model="form.password_confirmation"
                                            type="password"
                                            required
                                            class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-[#3B4C48]">
                                        Payment Method
                                    </label>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-[#E7F1EE] px-2.5 py-0.5 text-[10px] font-semibold text-[#2F6F65]"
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
                                                ? 'border-[#2F6F65] bg-[#E7F1EE]/60'
                                                : 'border-[#E2DBD0] bg-white'
                                        "
                                    >
                                        <input
                                            v-model="form.payment_method"
                                            type="radio"
                                            :value="method.value"
                                            class="mt-1 accent-[#2F6F65]"
                                        />
                                        <span>
                                            <span class="block text-sm font-semibold text-[#1F2D2B]">
                                                {{ method.label }}
                                            </span>
                                            <span class="block text-xs text-[#5A6D68]">
                                                {{ method.description }}
                                            </span>
                                        </span>
                                    </label>
                                </div>
                                <InputError class="mt-1" :message="form.errors.payment_method" />
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-start gap-2.5 text-xs text-[#3B4C48]">
                                    <input
                                        v-model="form.terms_accepted"
                                        type="checkbox"
                                        required
                                        class="mt-0.5 accent-[#2F6F65]"
                                    />
                                    <span>
                                        I have read and agree to the
                                        <a
                                            :href="termsPdf"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-semibold text-[#2F6F65] underline underline-offset-2 hover:text-[#24584F]"
                                        >
                                            Terms and Conditions
                                        </a>.
                                    </span>
                                </label>
                                <InputError :message="form.errors.terms_accepted" />
                            </div>

                            <InputError :message="form.errors.workshop_id" />

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full rounded-full bg-[#D96B43] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#C35A34] disabled:opacity-60"
                            >
                                <template v-if="paymongoEnabled">
                                    {{ form.processing ? 'Connecting to PayMongo...' : 'Continue to PayMongo' }}
                                </template>
                                <template v-else>
                                    {{ form.processing ? 'Creating Order...' : 'Proceed to Payment' }}
                                </template>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-3xl border border-[#E8E2D6] bg-white p-6 shadow-sm">
                        <span class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                            Order Summary
                        </span>
                        <h2 class="mt-2 text-lg font-bold text-[#1F2D2B]">
                            {{ workshop.title }}
                        </h2>
                        <p class="mt-2 text-sm text-[#52635E]">
                            {{ workshop.subtitle }}
                        </p>

                        <div class="mt-5 space-y-2 border-t border-[#F0EBE1] pt-4 text-sm">
                            <div class="flex justify-between">
                                <span class="text-[#52635E]">Replay access</span>
                                <span class="font-medium">{{ workshop.recording_access_days }} days</span>
                            </div>
                            <div class="flex justify-between text-base font-bold text-[#1F2D2B]">
                                <span>Total</span>
                                <span>{{ formatPeso(workshop.price) }}</span>
                            </div>
                        </div>

                        <div class="mt-5 flex items-start gap-2 rounded-2xl bg-[#F4EFE6] p-3.5 text-xs text-[#52635E]">
                            <ShieldCheck class="mt-0.5 h-4 w-4 shrink-0 text-[#2F6F65]" />
                            <span>
                                Once payment is verified, Stage 1 screening unlocks immediately in your Parent Portal.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
