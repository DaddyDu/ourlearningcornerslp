<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, Calendar, Info, QrCode, ShieldCheck, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { store as checkoutStore, show as checkoutShow } from '@/routes/checkout';
import type { PaymentMethodOption, PublicWorkshop } from '@/types/workshop';
import termsPdf from '../../../assets/terms_and_condition/Our_Learning_Corner_Recorded_Seminars_Terms_and_Conditions.pdf';

const props = defineProps<{
    workshop: PublicWorkshop | null;
    paymentMethods: PaymentMethodOption[];
    paymongoEnabled?: boolean;
    paymentMode?: 'gateway' | 'qr_manual';
}>();

const emit = defineEmits<{
    close: [];
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isQrManual = computed(() => props.paymentMode === 'qr_manual');

const form = useForm({
    workshop_id: props.workshop?.id ?? 0,
    workshop_variant_id: null as number | null,
    payment_method: props.paymentMethods?.[0]?.value ?? 'gcash',
    popup: true,
    name: '',
    email: '',
    phone: '',
    child_name: '',
    child_age: '',
    password: '',
    password_confirmation: '',
    terms_accepted: false,
});

const variants = computed(() => props.workshop?.variants ?? []);

const selectedVariant = computed(() =>
    variants.value.find((v) => v.id === form.workshop_variant_id) ?? variants.value[0] ?? null,
);

watch(
    () => props.workshop,
    (workshop) => {
        if (workshop) {
            form.workshop_id = workshop.id;
            form.workshop_variant_id = workshop.variants?.[0]?.id ?? null;
            form.payment_method = props.paymentMethods?.[0]?.value ?? 'gcash';
            form.terms_accepted = false;
            form.clearErrors();
        }
    },
    { immediate: true },
);

function submit(): void {
    form.post(checkoutStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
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
                class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-[#DCE7F0] bg-white p-6 shadow-2xl sm:p-8"
            >
                <button
                    type="button"
                    class="absolute top-5 right-5 rounded-full border border-[#DCE7F0] bg-white p-2 text-[#64748B] transition hover:text-[#1A3668]"
                    aria-label="Close checkout"
                    @click="emit('close')"
                >
                    <X class="h-4 w-4" />
                </button>

                <!-- 3-Step Indicator -->
                <div class="mb-5 flex flex-wrap items-center justify-center gap-2 text-xs font-semibold">
                    <span class="inline-flex items-center gap-2 text-[#0EA5A4]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#0EA5A4] text-white">1</span>
                        Registration
                    </span>
                    <span class="h-px w-8 bg-[#DCE7F0]" />
                    <span class="inline-flex items-center gap-2 text-[#94A3B8]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#E2ECF4] text-[#64748B]">2</span>
                        Payment
                    </span>
                    <span class="h-px w-8 bg-[#DCE7F0]" />
                    <span class="inline-flex items-center gap-2 text-[#94A3B8]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#E2ECF4] text-[#64748B]">3</span>
                        Confirmation
                    </span>
                </div>

                <h2
                    id="checkout-modal-title"
                    class="text-2xl font-extrabold tracking-tight text-[#1A3668]"
                >
                    Complete Your Registration
                </h2>

                <!-- Workshop Summary Banner -->
                <div class="mt-4 flex flex-col justify-between gap-4 rounded-2xl bg-[#E6F7F7]/80 p-4 sm:flex-row sm:items-center">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-[#0EA5A4] shadow-2xs">
                            <Calendar class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[#1A3668]">{{ workshop.title }}</p>
                            <p class="text-xs text-[#475569]">{{ workshop.category }}</p>
                        </div>
                    </div>
                    <div v-if="(workshop.session_lines?.length ?? 0) > 0 || workshop.session_time_label" class="text-xs text-[#475569] sm:text-right">
                        <p v-for="line in workshop.session_lines" :key="line" class="font-medium text-[#1A3668]">
                            {{ line }}
                        </p>
                        <p v-if="workshop.session_time_label" class="mt-0.5 text-[#0EA5A4]">
                            {{ workshop.session_time_label }}
                        </p>
                    </div>
                </div>

                <form class="mt-6 space-y-6" @submit.prevent="submit">
                    <!-- Step 1: Choose your access duration (Variants) -->
                    <div v-if="variants.length > 0">
                        <h3 class="text-sm font-bold text-[#1A3668]">
                            1. Choose your access duration
                        </h3>

                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <label
                                v-for="variant in variants"
                                :key="variant.id"
                                class="flex cursor-pointer flex-col items-center rounded-2xl border-2 p-4 text-center transition"
                                :class="
                                    form.workshop_variant_id === variant.id
                                        ? 'border-[#0EA5A4] bg-[#E6F7F7]/50 shadow-xs'
                                        : 'border-[#DCE7F0] bg-white hover:border-[#0EA5A4]/50'
                                "
                            >
                                <input
                                    v-model="form.workshop_variant_id"
                                    type="radio"
                                    :value="variant.id"
                                    class="sr-only"
                                />
                                <span
                                    class="mb-2.5 flex h-5 w-5 items-center justify-center rounded-full border-2 transition"
                                    :class="
                                        form.workshop_variant_id === variant.id
                                            ? 'border-[#E93578] bg-[#E93578]'
                                            : 'border-[#CBD5E1] bg-white'
                                    "
                                >
                                    <span
                                        v-if="form.workshop_variant_id === variant.id"
                                        class="h-2 w-2 rounded-full bg-white"
                                    />
                                </span>
                                <span class="text-xs font-bold text-[#1A3668]">
                                    {{ variant.name }}
                                </span>
                                <div v-if="variant.discounted_price !== null && variant.discounted_price < variant.price" class="mt-1 flex flex-col items-center">
                                    <span class="text-xs font-medium text-[#94A3B8] line-through">
                                        {{ formatPeso(variant.price) }}
                                    </span>
                                    <span class="text-xl font-extrabold text-[#E93578]">
                                        {{ formatPeso(variant.discounted_price) }}
                                    </span>
                                </div>
                                <span v-else class="mt-1 text-xl font-extrabold text-[#1A3668]">
                                    {{ formatPeso(variant.price) }}
                                </span>
                                <span v-if="variant.description" class="mt-1.5 text-[11px] leading-relaxed text-[#64748B]">
                                    {{ variant.description }}
                                </span>
                            </label>
                        </div>
                        <InputError class="mt-1" :message="form.errors.workshop_variant_id" />

                        <div class="mt-3 flex items-start gap-2.5 rounded-2xl bg-[#E6F7F7]/70 px-4 py-3 text-xs text-[#475569]">
                            <Info class="mt-0.5 h-4 w-4 shrink-0 text-[#0EA5A4]" />
                            <div>
                                <p class="font-semibold text-[#1A3668]">
                                    Selected plan: {{ selectedVariant?.name }} ({{ selectedVariant?.access_days }} days access)
                                </p>
                                <p class="mt-0.5">
                                    You can watch and review the workshop recordings within your selected access duration.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Your information -->
                    <div>
                        <h3 class="text-sm font-bold text-[#1A3668]">
                            {{ variants.length > 0 ? '2. Your information' : '1. Your information' }}
                        </h3>

                        <div
                            v-if="user"
                            class="mt-3 rounded-2xl border border-[#BCE8E8] bg-[#E6F7F7]/70 p-4 text-sm text-[#1A3668]"
                        >
                            Enrolling as <strong>{{ user.name }}</strong> ({{ user.email }})
                        </div>

                        <div v-else class="mt-3 grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Parent's full name <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Juan Dela Cruz"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.name" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Email address <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    required
                                    placeholder="juan@email.com"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Child's name <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.child_name"
                                    type="text"
                                    required
                                    placeholder="e.g. Juan Jr."
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.child_name" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Child's age <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.child_age"
                                    type="text"
                                    required
                                    placeholder="e.g. 4 years old"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.child_age" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Create Portal Password <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.password"
                                    type="password"
                                    required
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.password" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Confirm Password <span class="text-[#E93578]">*</span>
                                </label>
                                <input
                                    v-model="form.password_confirmation"
                                    type="password"
                                    required
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                            </div>
                        </div>

                        <div v-if="user" class="mt-3 grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Child's name
                                </label>
                                <input
                                    v-model="form.child_name"
                                    type="text"
                                    placeholder="e.g. Juan Jr."
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.child_name" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1A3668]">
                                    Child's age
                                </label>
                                <input
                                    v-model="form.child_age"
                                    type="text"
                                    placeholder="e.g. 4 years old"
                                    class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3.5 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:bg-white focus:outline-none"
                                />
                                <InputError class="mt-1" :message="form.errors.child_age" />
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Payment method -->
                    <div>
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#1A3668]">
                                {{ variants.length > 0 ? '3. Payment method' : '2. Payment method' }}
                            </h3>
                            <span
                                v-if="isQrManual"
                                class="inline-flex items-center gap-1 rounded-full bg-[#E6F7F7] px-2.5 py-0.5 text-[10px] font-semibold text-[#0EA5A4]"
                            >
                                <QrCode class="h-3 w-3" />
                                QR Payment · Admin Validated
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-[#E6F7F7] px-2.5 py-0.5 text-[10px] font-semibold text-[#0EA5A4]"
                            >
                                <ShieldCheck class="h-3 w-3" />
                                Secured by PayMongo
                            </span>
                        </div>

                        <div
                            v-if="isQrManual"
                            class="rounded-2xl border-2 border-[#0EA5A4]/40 bg-[#F4F8FB] p-4"
                        >
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E6F7F7] text-[#0EA5A4]">
                                    <QrCode class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-[#1A3668]">
                                        {{ paymentMethods[0]?.label ?? 'Bank / E-Wallet QR Payment' }}
                                    </p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-[#475569]">
                                        {{ paymentMethods[0]?.description }}
                                    </p>
                                    <p class="mt-1.5 text-[11px] font-medium text-[#0EA5A4]">
                                        Click <strong>Complete Registration</strong> below to view the QR code and complete your payment.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div v-else class="grid gap-2.5 sm:grid-cols-2">
                            <label
                                v-for="method in paymentMethods"
                                :key="method.value"
                                class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-3.5 transition"
                                :class="
                                    form.payment_method === method.value
                                        ? 'border-[#E93578] bg-[#FDF2F7]/70'
                                        : 'border-[#DCE7F0] bg-white hover:border-[#0EA5A4]/50'
                                "
                            >
                                <input
                                    v-model="form.payment_method"
                                    type="radio"
                                    :value="method.value"
                                    class="sr-only"
                                />
                                <span
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition"
                                    :class="
                                        form.payment_method === method.value
                                            ? 'border-[#E93578] bg-[#E93578]'
                                            : 'border-[#CBD5E1] bg-white'
                                    "
                                >
                                    <span
                                        v-if="form.payment_method === method.value"
                                        class="h-2 w-2 rounded-full bg-white"
                                    />
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-[#1A3668]">
                                        {{ method.label }}
                                    </span>
                                    <span class="block text-[11px] text-[#64748B]">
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
                                class="mt-0.5 h-4 w-4 rounded accent-[#E93578]"
                            />
                            <span>
                                I have read and agree to the
                                <a
                                    :href="termsPdf"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-[#1A3668] underline underline-offset-2 hover:text-[#0EA5A4]"
                                >
                                    Terms &amp; Conditions
                                </a>. <span class="text-[#E93578]">*</span>
                            </span>
                        </label>
                        <InputError :message="form.errors.terms_accepted" />
                    </div>

                    <InputError :message="form.errors.workshop_id" />

                    <div class="space-y-3 pt-1">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#E93578] px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667] disabled:opacity-60"
                        >
                            <span>
                                <template v-if="paymongoEnabled">
                                    {{ form.processing ? 'Connecting to PayMongo...' : 'Complete Registration' }}
                                </template>
                                <template v-else>
                                    {{ form.processing ? 'Creating Order...' : 'Complete Registration' }}
                                </template>
                            </span>
                            <ArrowRight class="h-4 w-4" />
                        </button>

                        <div class="text-center">
                            <Link
                                :href="checkoutShow(workshop.slug)"
                                class="text-xs font-medium text-[#0EA5A4] underline underline-offset-4 hover:text-[#0B8382]"
                            >
                                Open full registration page
                            </Link>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
