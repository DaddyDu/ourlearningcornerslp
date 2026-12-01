<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    CalendarClock,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    CreditCard,
    HeartHandshake,
    Mail,
    MessageCircleHeart,
    PlayCircle,
    Search,
    ShieldCheck,
    Sparkles,
    Users,
    Video,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import AboutSection from '@/components/public/AboutSection.vue';
import AdvocaciesSection from '@/components/public/AdvocaciesSection.vue';
import CheckoutModal from '@/components/public/CheckoutModal.vue';
import Navbar from '@/components/public/Navbar.vue';
import StatsSection from '@/components/public/StatsSection.vue';
import WorkshopCard from '@/components/public/WorkshopCard.vue';
import WorkshopCarousel from '@/components/public/WorkshopCarousel.vue';
import WorkshopGallery from '@/components/public/WorkshopGallery.vue';
import { login } from '@/routes';
import { store as contactStore } from '@/routes/contact';
import type {
    FaqItem,
    PaymentMethodOption,
    PublicWorkshop,
    TestimonialItem,
} from '@/types/workshop';

const props = defineProps<{
    workshops: PublicWorkshop[];
    faqs: FaqItem[];
    testimonials: TestimonialItem[];
    paymentMethods?: PaymentMethodOption[];
    paymongoEnabled?: boolean;
}>();

const page = usePage();
const flashStatus = computed(() => (page.props.flash as { status?: string } | undefined)?.status ?? null);

const activeCategory = ref<string>('All Programs');
const workshopSearch = ref<string>('');
const catalogPage = ref<number>(1);
const CATALOG_PAGE_SIZE = 6;
const openFaqId = ref<number | null>(props.faqs[0]?.id ?? null);
const selectedWorkshop = ref<PublicWorkshop | null>(null);

const categories = [
    'All Programs',
    'Upcoming Cohorts',
    'Parent Coaching',
    'Self-Paced / Replay',
];

const filteredWorkshops = computed(() => {
    const byCategory =
        activeCategory.value === 'All Programs'
            ? props.workshops
            : props.workshops.filter((w) => w.category === activeCategory.value);

    const q = workshopSearch.value.trim().toLowerCase();
    if (q === '') {
        return byCategory;
    }

    return byCategory.filter((w) =>
        `${w.title} ${w.subtitle} ${w.category}`.toLowerCase().includes(q),
    );
});

const catalogTotalPages = computed(() =>
    Math.max(1, Math.ceil(filteredWorkshops.value.length / CATALOG_PAGE_SIZE)),
);

const paginatedWorkshops = computed(() => {
    const start = (catalogPage.value - 1) * CATALOG_PAGE_SIZE;

    return filteredWorkshops.value.slice(start, start + CATALOG_PAGE_SIZE);
});

watch([activeCategory, workshopSearch], () => {
    catalogPage.value = 1;
});

const featuredWorkshop = computed(() => props.workshops[0] ?? null);

function categoryCount(category: string): number {
    if (category === 'All Programs') {
        return props.workshops.length;
    }

    return props.workshops.filter((w) => w.category === category).length;
}

function formatPeso(amount: number): string {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);
}

const structuredDataJson = computed(() =>
    JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'EducationalOrganization',
        name: 'Our Learning Corner',
        description:
            'Neurodiversity-affirming, play-based speech and language workshops and parent coaching for Filipino families, led by PRC-licensed SLP Teacher Jacq.',
        email: 'teacherjacq@ourlearningcornerslp.com',
        hasOfferCatalog: {
            '@type': 'OfferCatalog',
            name: 'Parent Speech & Language Workshops',
            itemListElement: props.workshops.map((workshop) => ({
                '@type': 'Course',
                name: workshop.title,
                description: workshop.subtitle,
                provider: {
                    '@type': 'Organization',
                    name: 'Our Learning Corner',
                },
                offers: {
                    '@type': 'Offer',
                    price: workshop.price,
                    priceCurrency: 'PHP',
                },
            })),
        },
    }),
);

const enrollmentHighlights = [
    { icon: ClipboardCheck, label: 'Personal Screening Review' },
    { icon: Users, label: 'Small-Group Cohort Matching' },
    { icon: Video, label: 'Live Zoom (PHT)' },
    { icon: PlayCircle, label: '3-Month Replay Access' },
    { icon: ShieldCheck, label: 'PayMongo · GCash, Maya, QR Ph & Card' },
];

const defaultPaymentMethods: PaymentMethodOption[] = [
    { value: 'gcash', label: 'GCash', description: 'Pay securely via PayMongo GCash' },
    { value: 'maya', label: 'Maya', description: 'Pay securely via PayMongo Maya' },
    { value: 'bank_transfer', label: 'QR Ph / Online Banking', description: 'Pay via PayMongo QR Ph or Direct Online Banking' },
    { value: 'card', label: 'Credit / Debit Card', description: 'Visa or Mastercard via PayMongo' },
];

const availablePaymentMethods = computed(() =>
    props.paymentMethods && props.paymentMethods.length > 0 ? props.paymentMethods : defaultPaymentMethods,
);

const contactForm = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
});

function submitContact(): void {
    contactForm.post(contactStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            contactForm.reset();
        },
    });
}

function toggleFaq(id: number): void {
    openFaqId.value = openFaqId.value === id ? null : id;
}

const trustBadges = [
    { icon: Award, label: 'PRC-Licensed Filipino SLP' },
    { icon: Users, label: 'Small Group Cohort Matching' },
    { icon: PlayCircle, label: '3-Month Replay Access' },
    { icon: HeartHandshake, label: 'Parent-Friendly Home Strategies' },
];

const steps = [
    {
        step: 'Step 1',
        icon: CreditCard,
        title: 'Register & Pay',
        description:
            'Create your parent account and complete checkout via GCash, Maya, Bank Transfer, or Card for instant portal access.',
    },
    {
        step: 'Step 2',
        icon: ClipboardCheck,
        title: 'Complete Screening Form',
        description:
            'Share your child’s current communication profile, home language, and goals so Teacher Jacq can review your family’s needs.',
    },
    {
        step: 'Step 3',
        icon: Video,
        title: 'Get Matched & Join Live',
        description:
            'Receive your small-group cohort assignment (e.g., Nonconversant Group), time-gated Zoom links, and tailored handouts.',
    },
];
</script>

<template>
    <Head title="Our Learning Corner — Filipino Parent Speech & Language Workshops | Teacher Jacq">
        <meta
            name="description"
            content="Neurodiversity-affirming, play-based speech and language workshops for Filipino families led by PRC-licensed SLP Teacher Jacq. Small-group cohort matching, live Zoom sessions (PHT), 3-month replay access, and home strategies."
        />
        <meta
            property="og:title"
            content="Our Learning Corner — A Safe Space to Grow Your Child’s Voice"
        />
        <meta
            property="og:description"
            content="Join Teacher Jacq’s small-group caregiver workshops and parent coaching. Personalized communication screening, live PHT Zoom cohorts, and practical English & Taglish home strategies."
        />
        <meta property="og:type" content="website" />
        <component :is="'script'" type="application/ld+json" v-text="structuredDataJson" />
    </Head>

    <div class="min-h-screen scroll-smooth bg-[#FDFBF7] text-[#1F2D2B]">
        <Navbar />

        <main>
            <!-- Workshop & Teacher Jacq Carousel -->
            <WorkshopCarousel />

            <!-- Hero Section -->
            <section class="relative overflow-hidden border-b border-[#EFE9DD] bg-gradient-to-b from-[#FDFBF7] via-[#F7F3EA] to-[#FDFBF7]">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                    <div class="grid items-center gap-12 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-[#E7F1EE] px-4 py-1.5 text-xs font-semibold tracking-wide text-[#2F6F65]"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                Led by Teacher Jacq · Filipino Speech-Language Pathologist
                            </span>

                            <h1
                                class="mt-5 text-4xl font-bold tracking-tight text-[#1F2D2B] sm:text-5xl lg:text-[3.25rem] lg:leading-[1.12]"
                            >
                                A Safe Space to Grow Your Child’s Voice at Home
                            </h1>

                            <p class="mt-5 max-w-2xl text-base leading-relaxed text-[#4B5C58] sm:text-lg">
                                Neurodiversity-affirming, play-based workshops and parent coaching built for Filipino families. We match caregivers into small cohorts by communication profile—so every strategy you learn fits your child right now.
                            </p>

                            <div class="mt-8 flex flex-wrap items-center gap-4">
                                <a
                                    href="#workshops"
                                    class="inline-flex items-center justify-center rounded-full bg-[#D96B43] px-7 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#C35A34]"
                                >
                                    Explore Workshops
                                </a>
                                <a
                                    href="#how-it-works"
                                    class="inline-flex items-center justify-center rounded-full border border-[#C9D8D3] bg-white px-7 py-3.5 text-sm font-semibold text-[#2F6F65] transition hover:bg-[#E7F1EE]"
                                >
                                    How Enrollment Works
                                </a>
                            </div>

                            <div class="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div
                                    v-for="badge in trustBadges"
                                    :key="badge.label"
                                    class="flex items-center gap-3 rounded-2xl border border-[#E8E2D6] bg-white/90 px-4 py-3 shadow-xs"
                                >
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E7F1EE] text-[#2F6F65]"
                                    >
                                        <component :is="badge.icon" class="h-4 w-4" />
                                    </span>
                                    <span class="text-sm font-medium text-[#2A3B38]">
                                        {{ badge.label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            <div
                                class="rounded-[2rem] border border-[#E4DDD0] bg-white p-7 shadow-lg"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FDF3EE] text-[#D96B43]"
                                        >
                                            <MessageCircleHeart class="h-6 w-6" />
                                        </span>
                                        <div>
                                            <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                                                {{ featuredWorkshop ? 'Next Upcoming Cohort' : 'Thoughtful Cohort Matching' }}
                                            </p>
                                            <h2 class="text-lg font-bold text-[#1F2D2B]">
                                                {{ featuredWorkshop ? featuredWorkshop.title : 'Why Our Workshops Are Gated' }}
                                            </h2>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-if="featuredWorkshop"
                                    class="mt-4 rounded-2xl border border-[#EFE9DD] bg-[#FDFBF7] p-4"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="rounded-full bg-[#E7F1EE] px-2.5 py-1 font-semibold text-[#2F6F65]">
                                            {{ featuredWorkshop.category }}
                                        </span>
                                        <span
                                            v-if="featuredWorkshop.remaining_slots !== null"
                                            class="font-semibold text-[#B8522E]"
                                        >
                                            {{ featuredWorkshop.remaining_slots }} slots remaining
                                        </span>
                                    </div>
                                    <p class="mt-2.5 text-sm leading-relaxed text-[#465753]">
                                        {{ featuredWorkshop.subtitle }}
                                    </p>
                                    <div
                                        v-if="featuredWorkshop.next_session_label"
                                        class="mt-3 flex items-center gap-2 text-xs font-medium text-[#1F2D2B]"
                                    >
                                        <CalendarClock class="h-4 w-4 shrink-0 text-[#D96B43]" />
                                        <span>{{ featuredWorkshop.next_session_label }}</span>
                                    </div>
                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-[#EAE3D7] pt-3">
                                        <div>
                                            <span class="text-[11px] font-medium text-[#6B7B76] uppercase">Fee</span>
                                            <p class="text-xl font-extrabold text-[#1F2D2B]">
                                                {{ formatPeso(featuredWorkshop.price) }}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-[#D96B43] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#C35A34]"
                                            @click="selectedWorkshop = featuredWorkshop"
                                        >
                                            Reserve Your Slot
                                            <ArrowRight class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>

                                <p v-else class="mt-4 text-sm leading-relaxed text-[#52635E]">
                                    Every family completes a short communication screening after checkout. Teacher Jacq personally reviews each form before placing you into a small group like
                                    <strong class="text-[#1F2D2B]">Nonconversant Group</strong> or
                                    <strong class="text-[#1F2D2B]">Early Communicators</strong>.
                                </p>

                                <ul class="mt-5 space-y-2.5 border-t border-[#F0EBE1] pt-4 text-sm text-[#354642]">
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#2F6F65]" />
                                        <span>Personal screening review for small-group cohort matching</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#2F6F65]" />
                                        <span>Practical English &amp; Taglish home routines (PHT Zoom)</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#2F6F65]" />
                                        <span>3-month replay access + permanent PDF handouts</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Workshop & Course Catalog (Emphasized Early for Visitors) -->
            <section id="workshops" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                            Programs &amp; Upcoming Cohorts
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1F2D2B]">
                            Workshop &amp; Course Catalog
                        </h2>
                        <p class="mt-2 max-w-2xl text-sm text-[#52635E]">
                            Choose the workshop that fits your family’s goals. Every enrollment includes screening-based cohort placement, live Zoom access, and downloadable home guides.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="category in categories"
                            :key="category"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold transition sm:text-sm"
                            :class="
                                activeCategory === category
                                    ? 'bg-[#2F6F65] text-white shadow-xs'
                                    : 'border border-[#E2DBD0] bg-white text-[#4B5C58] hover:border-[#2F6F65]'
                            "
                            @click="activeCategory = category"
                        >
                            <span>{{ category }}</span>
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[10px]"
                                :class="
                                    activeCategory === category
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#F3EFE6] text-[#52635E]'
                                "
                            >
                                {{ categoryCount(category) }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Search & Highlights Strip -->
                <div class="mt-7 flex flex-col gap-3 rounded-2xl border border-[#E8E2D6] bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        <div
                            v-for="item in enrollmentHighlights"
                            :key="item.label"
                            class="flex items-center gap-2 text-xs font-medium text-[#354642]"
                        >
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-[#E7F1EE] text-[#2F6F65]">
                                <component :is="item.icon" class="h-3.5 w-3.5" />
                            </span>
                            <span>{{ item.label }}</span>
                        </div>
                    </div>

                    <div v-if="workshops.length > 6" class="relative shrink-0 lg:w-60">
                        <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#7A8884]" />
                        <input
                            v-model="workshopSearch"
                            type="text"
                            placeholder="Search workshops..."
                            class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] py-2 pr-3 pl-8 text-xs text-[#1F2D2B] focus:border-[#2F6F65] focus:outline-none"
                        />
                    </div>
                </div>

                <div
                    v-if="paginatedWorkshops.length > 0"
                    class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3"
                >
                    <WorkshopCard
                        v-for="workshop in paginatedWorkshops"
                        :key="workshop.id"
                        :workshop="workshop"
                        @enroll="selectedWorkshop = $event"
                    />
                </div>
                <div
                    v-else
                    class="mt-8 rounded-3xl border border-dashed border-[#D8D1C5] bg-white p-10 text-center text-sm text-[#52635E]"
                >
                    No active programs match your search or category right now.
                </div>

                <!-- Catalog Pagination -->
                <div
                    v-if="catalogTotalPages > 1"
                    class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E8E2D6] bg-white px-5 py-3.5 text-xs text-[#52635E]"
                >
                    <p>
                        Showing
                        <span class="font-semibold text-[#1F2D2B]">
                            {{ (catalogPage - 1) * CATALOG_PAGE_SIZE + 1 }}–{{
                                Math.min(catalogPage * CATALOG_PAGE_SIZE, filteredWorkshops.length)
                            }}
                        </span>
                        of
                        <span class="font-semibold text-[#1F2D2B]">{{ filteredWorkshops.length }}</span>
                        programs
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="catalogPage <= 1"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-1.5 font-semibold text-[#1F2D2B] transition hover:border-[#2F6F65] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="catalogPage--"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                            <span>Previous</span>
                        </button>
                        <span class="px-2 font-medium text-[#1F2D2B]">
                            Page {{ catalogPage }} of {{ catalogTotalPages }}
                        </span>
                        <button
                            type="button"
                            :disabled="catalogPage >= catalogTotalPages"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-1.5 font-semibold text-[#1F2D2B] transition hover:border-[#2F6F65] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="catalogPage++"
                        >
                            <span>Next</span>
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </section>

            <!-- 3-Step Workshop Flow -->
            <section id="how-it-works" class="scroll-mt-20 border-y border-[#EFE9DD] bg-[#F7F3EA]/70 py-16">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                            Clear Expectations Before You Enroll
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1F2D2B]">
                            How Our 3-Step Workshop Flow Works
                        </h2>
                    </div>

                    <div class="mt-10 grid gap-6 md:grid-cols-3">
                        <div
                            v-for="item in steps"
                            :key="item.step"
                            class="rounded-3xl border border-[#E8E2D6] bg-white p-6 shadow-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#E7F1EE] text-[#2F6F65]"
                                >
                                    <component :is="item.icon" class="h-5 w-5" />
                                </span>
                                <span class="text-xs font-bold tracking-wider text-[#D96B43] uppercase">
                                    {{ item.step }}
                                </span>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-[#1F2D2B]">
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-[#52635E]">
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Guided By These Advocacies -->
            <AdvocaciesSection />

            <!-- About Our Learning Corner & The Person Behind -->
            <AboutSection />

            <!-- Fun Facts / Impact Stats -->
            <StatsSection />

            <!-- Workshop Gallery -->
            <WorkshopGallery />

            <!-- Testimonials & FAQs -->
            <section id="faqs" class="scroll-mt-20 border-t border-[#EFE9DD] bg-[#F7F3EA]/60 py-16">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="grid gap-12 lg:grid-cols-12">
                        <div class="lg:col-span-5">
                            <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                                Parent Voices
                            </p>
                            <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1F2D2B]">
                                Loved by Filipino Families
                            </h2>

                            <div class="mt-6 space-y-4">
                                <blockquote
                                    v-for="item in testimonials"
                                    :key="item.id"
                                    class="rounded-3xl border border-[#E8E2D6] bg-white p-5 shadow-xs"
                                >
                                    <p class="text-sm leading-relaxed text-[#354642]">
                                        “{{ item.quote }}”
                                    </p>
                                    <footer class="mt-3 text-xs font-semibold text-[#2F6F65]">
                                        {{ item.author_name }}
                                        <span v-if="item.relationship" class="font-normal text-[#6B7B76]">
                                            · {{ item.relationship }}
                                        </span>
                                    </footer>
                                </blockquote>
                            </div>
                        </div>

                        <div class="lg:col-span-7">
                            <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                                Frequently Asked Questions
                            </p>
                            <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1F2D2B]">
                                Everything Parents Ask Before Enrolling
                            </h2>

                            <div class="mt-6 space-y-3">
                                <div
                                    v-for="faq in faqs"
                                    :key="faq.id"
                                    class="overflow-hidden rounded-2xl border border-[#E8E2D6] bg-white"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-[#1F2D2B]"
                                        @click="toggleFaq(faq.id)"
                                    >
                                        <span>{{ faq.question }}</span>
                                        <ChevronDown
                                            class="h-4 w-4 shrink-0 text-[#2F6F65] transition-transform"
                                            :class="{ 'rotate-180': openFaqId === faq.id }"
                                        />
                                    </button>
                                    <div
                                        v-if="openFaqId === faq.id"
                                        class="border-t border-[#F0EBE1] px-5 py-4 text-sm leading-relaxed text-[#52635E]"
                                    >
                                        {{ faq.answer }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <section id="contact" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8">
                <div class="grid gap-10 rounded-[2rem] border border-[#E8E2D6] bg-white p-7 shadow-sm lg:grid-cols-12 lg:p-10">
                    <div class="lg:col-span-5">
                        <p class="text-xs font-semibold tracking-wider text-[#2F6F65] uppercase">
                            Get in Touch
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1F2D2B]">
                            Questions for Teacher Jacq?
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-[#52635E]">
                            Unsure which workshop fits your child best, or need help with GCash / bank transfer verification? Send us a message and we’ll respond within 1 business day.
                        </p>

                        <div class="mt-6 flex items-center gap-3 rounded-2xl bg-[#F7F3EA] p-4 text-sm">
                            <Mail class="h-5 w-5 shrink-0 text-[#2F6F65]" />
                            <a
                                href="mailto:teacherjacq@ourlearningcornerslp.com"
                                class="font-medium text-[#1F2D2B] hover:text-[#2F6F65]"
                            >
                                teacherjacq@ourlearningcornerslp.com
                            </a>
                        </div>
                    </div>

                    <form class="space-y-4 lg:col-span-7" @submit.prevent="submitContact">
                        <div
                            v-if="flashStatus"
                            class="rounded-2xl border border-[#B9D8CF] bg-[#E7F1EE] px-4 py-3 text-sm font-medium text-[#24584F]"
                        >
                            {{ flashStatus }}
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                    Your Name
                                </label>
                                <input
                                    v-model="contactForm.name"
                                    type="text"
                                    required
                                    placeholder="Maria Santos"
                                    class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                />
                                <InputError class="mt-1" :message="contactForm.errors.name" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                    Email Address
                                </label>
                                <input
                                    v-model="contactForm.email"
                                    type="email"
                                    required
                                    placeholder="you@example.com"
                                    class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                                />
                                <InputError class="mt-1" :message="contactForm.errors.email" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                Subject
                            </label>
                            <input
                                v-model="contactForm.subject"
                                type="text"
                                required
                                placeholder="Question about Nonconversant Group"
                                class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="contactForm.errors.subject" />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#3B4C48]">
                                Message
                            </label>
                            <textarea
                                v-model="contactForm.message"
                                rows="4"
                                required
                                placeholder="Tell us a little about your child or question..."
                                class="w-full rounded-xl border border-[#DCD5C8] bg-[#FDFBF7] px-3.5 py-2.5 text-sm focus:border-[#2F6F65] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="contactForm.errors.message" />
                        </div>

                        <button
                            type="submit"
                            :disabled="contactForm.processing"
                            class="rounded-full bg-[#2F6F65] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#24584F] disabled:opacity-60"
                        >
                            {{ contactForm.processing ? 'Sending...' : 'Send Inquiry' }}
                        </button>
                    </form>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-[#E8E2D6] bg-[#F7F3EA] py-10 text-sm text-[#52635E]">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
                <div>
                    <p class="font-semibold text-[#1F2D2B]">
                        Our Learning Corner — “A Safe Space to Grow”
                    </p>
                    <p class="mt-1 text-xs">
                        Accepted Payments via PayMongo: GCash · Maya · QR Ph / Online Banking · Visa / Mastercard
                    </p>
                    <p class="mt-1 text-xs text-[#6B7B76]">
                        © {{ new Date().getFullYear() }} Our Learning Corner SLP. All rights reserved.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-5 text-xs font-medium">
                    <a href="#workshops" class="hover:text-[#2F6F65]">Workshops</a>
                    <a href="#how-it-works" class="hover:text-[#2F6F65]">How It Works</a>
                    <a href="#about" class="hover:text-[#2F6F65]">About Teacher Jacq</a>
                    <a href="#workshop-gallery" class="hover:text-[#2F6F65]">Gallery</a>
                    <a href="#faqs" class="hover:text-[#2F6F65]">FAQs</a>
                    <a href="#contact" class="hover:text-[#2F6F65]">Contact</a>
                    <Link :href="login()" class="text-[#2F6F65] hover:underline">
                        Parent Login
                    </Link>
                </div>
            </div>
        </footer>

        <CheckoutModal
            :workshop="selectedWorkshop"
            :payment-methods="availablePaymentMethods"
            :paymongo-enabled="paymongoEnabled"
            @close="selectedWorkshop = null"
        />
    </div>
</template>
