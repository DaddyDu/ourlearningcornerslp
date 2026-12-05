<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Appearance settings" />

    <h1 class="sr-only">Appearance settings</h1>

    <div class="space-y-6">
        <div>
            <h2 class="text-lg font-bold text-[#1A3668]">Appearance settings</h2>
            <p class="text-xs text-[#475569]">Update the appearance settings for your account.</p>
        </div>
        <AppearanceTabs />
    </div>
</template>
