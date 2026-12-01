<script setup lang="ts">
import accessibleIcon from '../../../assets/icons/accessible-ethical-support-icon-scaled.png';
import connectionIcon from '../../../assets/icons/meaningful-human-connection-icon-scaled.png';
import neurodiversityIcon from '../../../assets/icons/neurodiversity-affirming-practices-icon-scaled.png';
import parentEducationIcon from '../../../assets/icons/parent-education-icon-scaled.png';

const advocacies = [
    {
        icon: neurodiversityIcon,
        title: 'Neurodiversity-Affirming Practices',
        description: 'Recognizing & supporting the unique human needs of individuals.',
    },
    {
        icon: parentEducationIcon,
        title: 'Parent Education',
        description: 'Sharing practical, family-friendly communication strategies at home.',
    },
    {
        icon: connectionIcon,
        title: 'Meaningful Human Connection',
        description: 'Guiding families toward trusting, respectful, and safe relationships.',
    },
    {
        icon: accessibleIcon,
        title: 'Accessible & Ethical Support',
        description: 'Finding legitimate therapy services and trusted professional resources.',
    },
];
</script>

<template>
    <section
        id="advocacies"
        class="border-b border-[#EFE9DD] bg-white py-16 sm:py-20"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="text-xs font-semibold tracking-[0.2em] text-[#7A8884] uppercase">
                    Guided by These
                </p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-[#333A39] uppercase sm:text-4xl">
                    Advocacies
                </h2>
            </div>

            <div class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="item in advocacies"
                    :key="item.title"
                    class="flex flex-col items-center text-center"
                >
                    <img
                        :src="item.icon"
                        :alt="item.title"
                        class="h-28 w-28 object-contain"
                        loading="lazy"
                    />
                    <h3 class="mt-5 text-base font-bold text-[#2D3634]">
                        {{ item.title }}
                    </h3>
                    <p class="mt-2 max-w-[240px] text-sm leading-relaxed text-[#6B7673]">
                        {{ item.description }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
