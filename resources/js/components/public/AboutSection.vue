<script setup lang="ts">
import { ArrowRight, CheckCircle2, X } from '@lucide/vue';
import { onMounted, onUnmounted, ref, watch } from 'vue';
import ourHistoryImg from '../../../assets/about/our history.png';
import ourMissionImg from '../../../assets/about/our mission.png';
import reelsImg from '../../../assets/about/reels.png';
import teacherJacqImg from '../../../assets/about/Screenshot-2026-09-14-at-12.28.46-AM.png';
import ourHistoryStoryImg from '../../../../storage/Screenshot-2026-09-15-at-5.10.47-PM.png';

type AboutModalType = 'history' | 'mission' | null;

const activeModal = ref<AboutModalType>(null);

const credentials = [
    'Creator of Our Learning Corner',
    'B.S. Speech-Language Pathology from University of Santo Tomas, Philippines',
    'DIR Floortime® Basic Practitioner, PROMPT-Trained & Natural Language Acquisition-informed speech-language pathologist',
    'A decade of experience in handling children with autism spectrum disorder, developmental language delays, apraxia of speech',
    'Holistic, family-centered, neurodiversity-affirming practices',
];

function openModal(type: Exclude<AboutModalType, null>): void {
    activeModal.value = type;
}

function closeModal(): void {
    activeModal.value = null;
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && activeModal.value !== null) {
        closeModal();
    }
}

watch(activeModal, (value) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = value ? 'hidden' : '';
    }
});

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});
</script>

<template>
    <div id="about">
        <!-- About Our Learning Corner (Our History & Our Mission) -->
        <section class="border-b border-[#EFE9DD] bg-white py-16 sm:py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-xs font-semibold tracking-[0.2em] text-[#7A8884] uppercase">
                        About
                    </p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-[#333A39] uppercase sm:text-4xl">
                        Our Learning Corner
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-[#52635E] sm:text-base">
                        We provide creative, family-centered communication solutions, creating meaningful experiences that support children and caregivers at home.
                    </p>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2">
                    <button
                        type="button"
                        class="group relative overflow-hidden rounded-3xl border border-[#E8E2D6] bg-[#FDFBF7] text-left shadow-sm transition hover:-translate-y-0.5 hover:border-[#2F6F65]/40 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6F65]"
                        @click="openModal('history')"
                    >
                        <img
                            :src="ourHistoryImg"
                            alt="Our Learning Corner — Our History"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                            loading="lazy"
                        />
                        <span
                            class="absolute right-4 bottom-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-4 py-2 text-xs font-semibold text-[#2F6F65] shadow-md backdrop-blur-sm transition group-hover:bg-[#2F6F65] group-hover:text-white"
                        >
                            Read Our History
                            <ArrowRight class="h-3.5 w-3.5" />
                        </span>
                    </button>

                    <button
                        type="button"
                        class="group relative overflow-hidden rounded-3xl border border-[#E8E2D6] bg-[#FDFBF7] text-left shadow-sm transition hover:-translate-y-0.5 hover:border-[#2F6F65]/40 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6F65]"
                        @click="openModal('mission')"
                    >
                        <img
                            :src="ourMissionImg"
                            alt="Our Learning Corner — Our Mission"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                            loading="lazy"
                        />
                        <span
                            class="absolute right-4 bottom-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-4 py-2 text-xs font-semibold text-[#2F6F65] shadow-md backdrop-blur-sm transition group-hover:bg-[#2F6F65] group-hover:text-white"
                        >
                            Read Our Mission
                            <ArrowRight class="h-3.5 w-3.5" />
                        </span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Popup Modal for Our History & Our Mission -->
        <Teleport to="body">
            <div
                v-if="activeModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-[#1F2D2B]/70 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                :aria-label="activeModal === 'history' ? 'Our History' : 'The Mission'"
                @click.self="closeModal"
            >
                <div
                    class="relative max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-3xl border border-[#E8E2D6] bg-[#FDFBF7] p-6 shadow-2xl sm:p-10"
                >
                    <button
                        type="button"
                        class="absolute top-4 right-4 inline-flex h-9 w-9 items-center justify-center rounded-full border border-[#E2DBD0] bg-white text-[#465753] transition hover:bg-[#E7F1EE] hover:text-[#1F2D2B]"
                        aria-label="Close modal"
                        @click="closeModal"
                    >
                        <X class="h-4 w-4" />
                    </button>

                    <!-- Our History Modal Content -->
                    <div v-if="activeModal === 'history'">
                        <div class="mb-6">
                            <span class="inline-flex items-center rounded-full bg-[#E7F1EE] px-3 py-1 text-xs font-semibold text-[#2F6F65]">
                                Our History
                            </span>
                            <h3 class="mt-2 text-2xl font-extrabold tracking-tight text-[#1F2D2B] sm:text-3xl">
                                How Our Learning Corner Began
                            </h3>
                        </div>

                        <div class="grid items-center gap-8 lg:grid-cols-12">
                            <div class="lg:col-span-5">
                                <div class="overflow-hidden rounded-2xl border border-[#E8E2D6] bg-white p-2.5 shadow-sm">
                                    <img
                                        :src="ourHistoryStoryImg"
                                        alt="Teacher Jacq — Our Learning Corner history"
                                        class="h-auto w-full rounded-xl object-cover"
                                    />
                                </div>
                            </div>

                            <div class="space-y-4 text-sm leading-relaxed text-[#465753] sm:text-[15px] lg:col-span-7">
                                <p>
                                    I am Teacher Jacq, a Filipino pediatric speech-language pathologist working across Central Luzon.
                                    Over the years, working in private clinics and alongside compassionate colleagues has taught me that
                                    supporting a child is never just about the child.
                                    <strong class="font-semibold text-[#1F2D2B]">It is a lot about the people and relationships around them.</strong>
                                </p>

                                <p>
                                    That became even clearer during the pandemic, when I started doing teletherapy and saw families in
                                    their own homes. I witnessed
                                    <strong class="font-semibold text-[#1F2D2B]">how much caregivers needed support.</strong>
                                    They needed help not just in knowing what to do, but in understanding why their child communicates
                                    the way they do, and how everyday interactions can become opportunities for connection and learning.
                                </p>

                                <p class="font-medium text-[#2F6F65]">
                                    My view of speech therapy changed.
                                </p>

                                <p>
                                    Communication and learning don’t just improve by practicing our speech and language targets.
                                    <strong class="font-semibold text-[#1F2D2B]">Effective communication starts with trusting and loving relationships with people who make a child feel safe, connected and understood.</strong>
                                </p>

                                <p class="font-medium text-[#2F6F65]">
                                    Then, social media opened another door.
                                </p>

                                <p>
                                    Parents were always looking for answers. Ang daming information! May tama, may mali, may hindi
                                    naman relevant sa experiences ng Filipino families... so I started sharing what I know:
                                    <strong class="font-semibold text-[#1F2D2B]">breaking down concepts and translating professional knowledge into something parents could actually understand and use at home.</strong>
                                </p>

                                <p>
                                    That eventually became Our Learning Corner. I believe parents deserve more than a list of
                                    techniques or materials to follow.
                                    <strong class="font-semibold text-[#1F2D2B]">They deserve understanding.</strong>
                                </p>
                            </div>
                        </div>

                        <div class="mt-8 flex items-center justify-between border-t border-[#E8E2D6] pt-5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#2F6F65] hover:underline"
                                @click="openModal('mission')"
                            >
                                Read The Mission
                                <ArrowRight class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="rounded-full bg-[#2F6F65] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#245951]"
                                @click="closeModal"
                            >
                                Close
                            </button>
                        </div>
                    </div>

                    <!-- Our Mission Modal Content -->
                    <div v-else-if="activeModal === 'mission'">
                        <div class="mx-auto max-w-2xl text-center">
                            <span class="inline-flex items-center rounded-full bg-[#E7F1EE] px-3 py-1 text-xs font-semibold text-[#2F6F65]">
                                Our Mission
                            </span>
                            <h3 class="mt-2 text-2xl font-extrabold tracking-tight text-[#1F2D2B] sm:text-3xl">
                                The Mission
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-[#465753] sm:text-base">
                                A caregiver education platform focused on guiding Filipino neurodivergent families towards
                                accessible communication supports that can be done outside speech therapy.
                            </p>
                        </div>

                        <div class="mt-8">
                            <h4 class="text-xl font-extrabold tracking-tight text-[#1F2D2B] sm:text-2xl">
                                What is this for?
                            </h4>

                            <div class="mt-5 grid items-center gap-8 lg:grid-cols-12">
                                <!-- Phone Reels Showcase -->
                                <div class="flex justify-center lg:col-span-5">
                                    <img
                                        :src="reelsImg"
                                        alt="Our Learning Corner Reels"
                                        class="h-auto w-full max-w-[280px] object-contain"
                                        loading="lazy"
                                    />
                                </div>

                                <!-- Mission Copy -->
                                <div class="space-y-4 text-sm leading-relaxed text-[#465753] sm:text-[15px] lg:col-span-7">
                                    <div>
                                        <p class="font-medium text-[#1F2D2B]">
                                            Parenting comes with a lot of questions.
                                        </p>
                                        <ul class="mt-2 space-y-1 pl-2 text-[#465753]">
                                            <li>“Normal ba ’to?”</li>
                                            <li>“Bakit niya ginagawa ’to?”</li>
                                            <li>“Paano ko ba ito iintindihin?”</li>
                                            <li>“Ano ang pwede kong gawin?”</li>
                                        </ul>
                                    </div>

                                    <p>
                                        And we don’t immediately ask “Ano ang activity na pwede kong gawin?”
                                    </p>

                                    <div>
                                        <p class="font-medium text-[#1F2D2B]">
                                            We start with:
                                        </p>
                                        <ul class="mt-2 space-y-1.5 pl-2 font-semibold text-[#B83280]">
                                            <li>What am I seeing?</li>
                                            <li>What does it tell me?</li>
                                            <li>Why might this be happening?</li>
                                            <li>And what would be a meaningful next step?</li>
                                        </ul>
                                    </div>

                                    <p class="font-bold text-[#1F2D2B]">
                                        The right step starts with understanding what you’re seeing.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 flex items-center justify-between border-t border-[#E8E2D6] pt-5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#2F6F65] hover:underline"
                                @click="openModal('history')"
                            >
                                Read Our History
                                <ArrowRight class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="rounded-full bg-[#2F6F65] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#245951]"
                                @click="closeModal"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- The Person Behind -->
        <section class="border-b border-[#EFE9DD] bg-[#FDFBF7] py-16 sm:py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-xs font-semibold tracking-[0.2em] text-[#7A8884] uppercase">
                        Our Learning Corner
                    </p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-[#333A39] uppercase sm:text-4xl">
                        The Person Behind
                    </h2>
                </div>

                <div class="mt-10 grid items-center gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-6">
                        <div class="overflow-hidden rounded-3xl border border-[#E8E2D6] bg-white p-3 shadow-sm">
                            <img
                                :src="teacherJacqImg"
                                alt="Jacquelyn O. Uera, RSLP — Filipino licensed speech-language pathologist"
                                class="h-auto w-full rounded-2xl object-contain"
                                loading="lazy"
                            />
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="rounded-3xl border border-[#E8E2D6] bg-white p-7 shadow-sm sm:p-9">
                            <span
                                class="inline-flex items-center rounded-full bg-[#E7F1EE] px-3 py-1 text-xs font-semibold text-[#2F6F65]"
                            >
                                Registered Speech-Language Pathologist
                            </span>
                            <h3 class="mt-3 text-2xl font-bold tracking-tight text-[#1F2D2B]">
                                Jacquelyn O. Uera, RSLP
                            </h3>

                            <ul class="mt-5 space-y-3.5 text-sm leading-relaxed text-[#465753]">
                                <li
                                    v-for="item in credentials"
                                    :key="item"
                                    class="flex items-start gap-3"
                                >
                                    <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#2F6F65]" />
                                    <span>{{ item }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
