<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { LockKeyhole } from '@lucide/vue';

defineProps<{
    expiresAtLabel?: string;
}>();
</script>

<template>
    <Head title="License Expired" />

    <div class="flex min-h-screen items-center justify-center bg-[#F4F8FB] px-4 py-12 text-[#1A3668]">
        <div class="w-full max-w-lg rounded-3xl border border-[#DCE7F0] bg-white p-8 text-center shadow-sm sm:p-10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#FDF2F7] text-[#E93578]">
                <LockKeyhole class="h-7 w-7" />
            </div>

            <p class="mt-5 text-xs font-bold tracking-wider text-[#E93578] uppercase">
                System Access Suspended
            </p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-[#1A3668]">
                License Activation Required
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-[#475569]">
                The preview period for this application ended on
                <span class="font-semibold text-[#1A3668]">{{ expiresAtLabel || 'January 15, 2027' }}</span>.
                To restore full access, please settle the remaining balance with the developer and add the provided
                <code class="rounded bg-[#F4F8FB] px-1.5 py-0.5 font-mono text-xs text-[#1A3668]">APP_LICENSE_CODE</code>
                to your environment configuration.
            </p>

            <div class="mt-6 rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-4 text-xs text-[#64748B]">
                Status: <span class="font-semibold text-[#E93578]">Expired / Unlicensed</span>
            </div>
        </div>
    </div>
</template>
