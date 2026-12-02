<script setup lang="ts">
const stats = [
    {
        value: '500 +',
        label: 'Live Workshop Participants',
    },
    {
        value: '99 %',
        label: 'Positive feedback',
    },
    {
        value: '350 +',
        label: 'Recorded Seminar Learners',
    },
    {
        value: '3',
        label: 'Years in Service',
    },
];
</script>

<template>
    <section class="border-b border-[#E2ECF4] bg-white py-14 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <p class="text-center text-xs font-semibold tracking-[0.2em] text-[#64748B] uppercase">
                Some Fun Facts About Our Agency?
            </p>

            <div class="mt-10 grid grid-cols-2 gap-8 sm:grid-cols-4">
                <div
                    v-for="stat in stats"
                    :key="stat.label"
                    class="flex flex-col items-center text-center"
                >
                    <p class="font-serif text-4xl font-bold tracking-tight text-[#0EA5A4] sm:text-5xl">
                        {{ stat.value }}
                    </p>
                    <p class="mt-2.5 text-sm font-medium text-[#475569]">
                        {{ stat.label }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
