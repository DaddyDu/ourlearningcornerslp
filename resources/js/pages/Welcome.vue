<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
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
    ExternalLink,
    Globe,
    HeartHandshake,
    Mail,
    MessageCircleHeart,
    PlayCircle,
    Search,
    Share2,
    ShieldCheck,
    Sparkles,
    Users,
    Video,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import cancellationPolicyUrl from '../../assets/refund_cancellation_policy/Refund_And_Cancellation_Policy.pdf';
import privacyPolicyUrl from '../../assets/privacy_policy/Privacy_Policy.pdf';
import termsAndConditionsUrl from '../../assets/terms_and_condition/Terms_and_Conditions.pdf';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AboutSection from '@/components/public/AboutSection.vue';
import AdvocaciesSection from '@/components/public/AdvocaciesSection.vue';
import CheckoutModal from '@/components/public/CheckoutModal.vue';
import Navbar from '@/components/public/Navbar.vue';
import OrderPaymentModal from '@/components/public/OrderPaymentModal.vue';
import StatsSection from '@/components/public/StatsSection.vue';
import WorkshopCard from '@/components/public/WorkshopCard.vue';
import WorkshopCarousel from '@/components/public/WorkshopCarousel.vue';
import WorkshopGallery from '@/components/public/WorkshopGallery.vue';
import { login } from '@/routes';
import type {
    FaqItem,
    OrderPopupPayload,
    PaymentMethodOption,
    PublicWorkshop,
    TestimonialItem,
} from '@/types/workshop';

const props = defineProps<{
    workshops: PublicWorkshop[];
    faqs: FaqItem[];
    testimonials: TestimonialItem[];
    socialLinks?: Array<{
        id: number;
        platform: string;
        label: string;
        url: string;
    }>;
    paymentMethods?: PaymentMethodOption[];
    paymongoEnabled?: boolean;
    paymentMode?: 'gateway' | 'qr_manual';
}>();

const activeCategory = ref<string>('All Programs');
const workshopSearch = ref<string>('');
const catalogPage = ref<number>(1);
const CATALOG_PAGE_SIZE = 6;
const openFaqId = ref<number | null>(props.faqs[0]?.id ?? null);
const faqModalOpen = ref(false);
const faqCategoryFilter = ref('All Categories');
const FAQ_PREVIEW_LIMIT = 5;

const faqCategories = [
    'All Categories',
    'About Our Learning Corner',
    'Seminars, Workshops & Learning Materials',
    'Registration & Payment',
    'Accessing Your Learning Materials',
    'Live Online Workshop Information',
    'Technical Support',
];

const previewFaqs = computed(() => props.faqs.slice(0, FAQ_PREVIEW_LIMIT));
const filteredModalFaqs = computed(() =>
    faqCategoryFilter.value === 'All Categories'
        ? props.faqs
        : props.faqs.filter((faq) => faq.category === faqCategoryFilter.value),
);

function faqAnswerLines(answer: string): string[] {
    return answer.split(/\r?\n/).map((line) => line.trim()).filter(Boolean);
}

function isFaqBullet(line: string): boolean {
    return /^([-*•]\s+|\d+[.)]\s+)/.test(line);
}

function isFaqHeading(line: string): boolean {
    return line.endsWith(':') || /^(Recorded seminars include|Live workshops include)$/i.test(line);
}

function faqBulletText(line: string): string {
    return line.replace(/^([-*•]\s+|\d+[.)]\s+)/, '');
}
const selectedWorkshop = ref<PublicWorkshop | null>(null);
const page = usePage();
const activeOrderPopup = ref<OrderPopupPayload | null>(null);

watch(
    () => (page.props.flash as { orderPopup?: OrderPopupPayload | null } | undefined)?.orderPopup ?? null,
    (popup) => {
        if (popup) {
            activeOrderPopup.value = popup;
        }
    },
    { immediate: true },
);

const categories = [
    'All Programs',
    'Individual Recorded Seminars',
    'Recorded Seminars Bundle',
    'Live Online Parent Workshop',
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

const featuredDiscount = computed(() => {
    const variants = featuredWorkshop.value?.variants ?? [];
    const discounted = variants.filter(
        (v) => v.discounted_price !== null && v.discounted_price < v.price,
    );

    if (discounted.length === 0) {
        return null;
    }

    const lowest = discounted.reduce((best, current) => {
        const bestEff = best.discounted_price ?? best.price;
        const currEff = current.discounted_price ?? current.price;

        return currEff < bestEff ? current : best;
    });

    const original = lowest.price;
    const sale = lowest.discounted_price ?? lowest.price;

    return {
        original,
        sale,
        percent: Math.round(((original - sale) / original) * 100),
        savings: original - sale,
    };
});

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
    { icon: ClipboardCheck, label: 'Recorded seminars & live workshops' },
    { icon: Users, label: 'Taglish Learning Materials' },
    { icon: Video, label: 'Downloadable handouts & guides' },
    { icon: PlayCircle, label: 'Flexible video access periods' },
    { icon: ShieldCheck, label: 'Multiple payment options: Gcash, QRPh, Maya' },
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

function toggleFaq(id: number): void {
    openFaqId.value = openFaqId.value === id ? null : id;
}

const trustBadges = [
    { icon: Award, label: 'PRC-Licensed Filipino SLP' },
    { icon: Users, label: 'Practical Ideas for Home & Daily Routines' },
    { icon: PlayCircle, label: 'Taglish learning materials with flexible pace' },
    { icon: HeartHandshake, label: 'Neurodiversity-AffirmingApproach' },
];

const steps = [
    {
        step: 'Step 1',
        icon: ClipboardCheck,
        title: 'Choose Your Learning Option',
        description:
            'Browse our recorded seminars and live online workshops. Select the topic and format that best fits your family’s needs.',
    },
    {
        step: 'Step 2',
        icon: CreditCard,
        title: 'Register and Pay',
        description:
            'Create your account, complete the registration details, and pay using the available payment options. Live workshop participants will also complete a child screening form for group placement.',
    },
    {
        step: 'Step 3',
        icon: Video,
        title: 'Access Your Parent Portal',
        description:
            'Find your enrolled seminars or workshop details, watch available recordings, join scheduled live sessions, and download your handouts and learning materials in your learning portal.',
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

    <div class="min-h-screen scroll-smooth bg-[#F4F8FB] text-[#1A3668]">
        <Navbar />

        <main>
            <!-- Workshop & Teacher Jacq Carousel -->
            <WorkshopCarousel />

            <!-- Hero Section -->
            <section class="relative overflow-hidden border-b border-[#E2ECF4] bg-gradient-to-b from-white via-[#F4F8FB] to-[#EBF6FD]">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                    <div class="grid items-center gap-12 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-[#E6F7F7] px-4 py-1.5 text-xs font-semibold tracking-wide text-[#0EA5A4]"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                Led by Teacher Jacq · Filipino Speech-Language Pathologist
                            </span>

                            <h1
                                class="mt-5 text-4xl font-bold tracking-tight text-[#1A3668] sm:text-5xl lg:text-[3.25rem] lg:leading-[1.12]"
                            >
                                Understand Your Child. Support Their Growth.
                            </h1>

                            <p class="mt-5 max-w-2xl text-base leading-relaxed text-[#475569] sm:text-lg">
                                Practical, neurodiversity-affirming parent education for Filipino families. Explore recorded seminars, live online workshops, and free resources on communication, behavior, and child development.
                            </p>

                            <div class="mt-8 flex flex-wrap items-center gap-4">
                                <a
                                    href="#workshops"
                                    class="inline-flex items-center justify-center rounded-full bg-[#E93578] px-7 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                                >
                                    Explore Workshops
                                </a>
                                <a
                                    href="#advocacies"
                                    class="inline-flex items-center justify-center rounded-full border border-[#DCE7F0] bg-white px-7 py-3.5 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:bg-[#E6F7F7]/50 hover:text-[#0EA5A4]"
                                >
                                    Get to Know OLC
                                </a>
                            </div>

                            <div class="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div
                                    v-for="badge in trustBadges"
                                    :key="badge.label"
                                    class="flex items-center gap-3 rounded-2xl border border-[#DCE7F0] bg-white/95 px-4 py-3 shadow-xs"
                                >
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E6F7F7] text-[#0EA5A4]"
                                    >
                                        <component :is="badge.icon" class="h-4 w-4" />
                                    </span>
                                    <span class="text-sm font-medium text-[#1A3668]">
                                        {{ badge.label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            <div
                                class="rounded-[2rem] border border-[#DCE7F0] bg-white p-7 shadow-lg"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FDF2F7] text-[#E93578]"
                                        >
                                            <MessageCircleHeart class="h-6 w-6" />
                                        </span>
                                        <div>
                                            <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                                                {{ featuredWorkshop ? 'Start Learning Here' : 'Thoughtful Cohort Matching' }}
                                            </p>
                                            <h2 class="text-lg font-bold text-[#1A3668]">
                                                {{ featuredWorkshop ? featuredWorkshop.title : 'Why Our Workshops Are Gated' }}
                                            </h2>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-if="featuredWorkshop"
                                    class="mt-4 overflow-hidden rounded-2xl border border-[#E2ECF4] bg-[#F4F8FB]"
                                >
                                    <div
                                        v-if="featuredDiscount"
                                        class="flex items-center justify-between gap-2 bg-gradient-to-r from-[#E93578] to-[#F43F5E] px-4 py-1.5 text-[11px] font-bold text-white"
                                    >
                                        <span class="inline-flex items-center gap-1">
                                            <Sparkles class="h-3 w-3" />
                                            <span>Promo · Save {{ featuredDiscount.percent }}%</span>
                                        </span>
                                        <span>{{ formatPeso(featuredDiscount.savings) }} OFF</span>
                                    </div>
                                    <div class="p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="rounded-full bg-[#E6F7F7] px-2.5 py-1 font-semibold text-[#0EA5A4]">
                                            {{ featuredWorkshop.category }}
                                        </span>
                                        <span
                                            v-if="featuredWorkshop.remaining_slots !== null"
                                            class="font-semibold text-[#E93578]"
                                        >
                                            {{ featuredWorkshop.remaining_slots }} slots remaining
                                        </span>
                                    </div>
                                    <p class="mt-2.5 text-sm leading-relaxed text-[#475569]">
                                        {{ featuredWorkshop.subtitle }}
                                    </p>
                                    <div
                                        v-if="featuredWorkshop.next_session_label"
                                        class="mt-3 flex items-center gap-2 text-xs font-medium text-[#1A3668]"
                                    >
                                        <CalendarClock class="h-4 w-4 shrink-0 text-[#E93578]" />
                                        <span>{{ featuredWorkshop.next_session_label }}</span>
                                    </div>
                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-[#E2ECF4] pt-3">
                                        <div>
                                            <span class="text-[11px] font-medium text-[#64748B] uppercase">Fee</span>
                                            <div v-if="featuredDiscount" class="flex items-baseline gap-2">
                                                <p class="text-xl font-extrabold text-[#E93578]">
                                                    {{ formatPeso(featuredWorkshop.price) }}
                                                </p>
                                                <span class="text-xs font-semibold text-[#94A3B8] line-through">
                                                    {{ formatPeso(featuredDiscount.original) }}
                                                </span>
                                            </div>
                                            <p v-else class="text-xl font-extrabold text-[#1A3668]">
                                                {{ formatPeso(featuredWorkshop.price) }}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                                            @click="selectedWorkshop = featuredWorkshop"
                                        >
                                            Enroll Now
                                            <ArrowRight class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                    </div>
                                </div>

                                <p v-else class="mt-4 text-sm leading-relaxed text-[#475569]">
                                    Every family completes a short communication screening after checkout. Teacher Jacq personally reviews each form before placing you into a small group like
                                    <strong class="text-[#1A3668]">Nonconversant Group</strong> or
                                    <strong class="text-[#1A3668]">Early Communicators</strong>.
                                </p>

                                <ul class="mt-5 space-y-2.5 border-t border-[#E2ECF4] pt-4 text-sm text-[#475569]">
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#0EA5A4]" />
                                        <span>Personal screening review for small-group cohort matching</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#0EA5A4]" />
                                        <span>Practical English &amp; Taglish home routines (PHT Zoom)</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#0EA5A4]" />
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
                        <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                            Programs &amp; Workshops
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1A3668]">
                            Workshop &amp; Course Catalog
                        </h2>
                        <p class="mt-2 max-w-2xl text-sm text-[#475569]">
                            Explore our recorded seminars and live online workshops, created to help Filipino families better understand their children's communication, development, and everyday needs. Learn at your own pace or join Teacher Jacq for interactive parent learning sessions.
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
                                    ? 'bg-[#0EA5A4] text-white shadow-xs'
                                    : 'border border-[#DCE7F0] bg-white text-[#475569] hover:border-[#0EA5A4] hover:text-[#0EA5A4]'
                            "
                            @click="activeCategory = category"
                        >
                            <span>{{ category }}</span>
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[10px]"
                                :class="
                                    activeCategory === category
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#F4F8FB] text-[#64748B]'
                                "
                            >
                                {{ categoryCount(category) }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Search & Highlights Strip -->
                <div class="mt-7 flex flex-col gap-3 rounded-2xl border border-[#DCE7F0] bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        <div
                            v-for="item in enrollmentHighlights"
                            :key="item.label"
                            class="flex items-center gap-2 text-xs font-medium text-[#1A3668]"
                        >
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-[#E6F7F7] text-[#0EA5A4]">
                                <component :is="item.icon" class="h-3.5 w-3.5" />
                            </span>
                            <span>{{ item.label }}</span>
                        </div>
                    </div>

                    <div v-if="workshops.length > 6" class="relative shrink-0 lg:w-60">
                        <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                        <input
                            v-model="workshopSearch"
                            type="text"
                            placeholder="Search workshops..."
                            class="w-full rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-2 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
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
                    class="mt-8 rounded-3xl border border-dashed border-[#DCE7F0] bg-white p-10 text-center text-sm text-[#475569]"
                >
                    No active programs match your search or category right now.
                </div>

                <!-- Catalog Pagination -->
                <div
                    v-if="catalogTotalPages > 1"
                    class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#DCE7F0] bg-white px-5 py-3.5 text-xs text-[#475569]"
                >
                    <p>
                        Showing
                        <span class="font-semibold text-[#1A3668]">
                            {{ (catalogPage - 1) * CATALOG_PAGE_SIZE + 1 }}–{{
                                Math.min(catalogPage * CATALOG_PAGE_SIZE, filteredWorkshops.length)
                            }}
                        </span>
                        of
                        <span class="font-semibold text-[#1A3668]">{{ filteredWorkshops.length }}</span>
                        programs
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="catalogPage <= 1"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3.5 py-1.5 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="catalogPage--"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                            <span>Previous</span>
                        </button>
                        <span class="px-2 font-medium text-[#1A3668]">
                            Page {{ catalogPage }} of {{ catalogTotalPages }}
                        </span>
                        <button
                            type="button"
                            :disabled="catalogPage >= catalogTotalPages"
                            class="inline-flex items-center gap-1 rounded-full border border-[#DCE7F0] bg-white px-3.5 py-1.5 font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="catalogPage++"
                        >
                            <span>Next</span>
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </section>

            <!-- 3-Step Workshop Flow -->
            <section id="how-it-works" class="scroll-mt-20 border-y border-[#E2ECF4] bg-white py-16">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                            Clear Expectations Before You Enroll
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1A3668]">
                            How Our 3-Step Workshop Flow Works
                        </h2>
                    </div>

                    <div class="mt-10 grid gap-6 md:grid-cols-3">
                        <div
                            v-for="item in steps"
                            :key="item.step"
                            class="rounded-3xl border border-[#DCE7F0] bg-[#F4F8FB] p-6 shadow-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#E6F7F7] text-[#0EA5A4]"
                                >
                                    <component :is="item.icon" class="h-5 w-5" />
                                </span>
                                <span class="text-xs font-bold tracking-wider text-[#E93578] uppercase">
                                    {{ item.step }}
                                </span>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-[#1A3668]">
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Guided By These Advocacies -->
            <AdvocaciesSection id="advocacies"/>

            <!-- About Our Learning Corner & The Person Behind -->
            <AboutSection />

            <!-- Fun Facts / Impact Stats -->
            <StatsSection />

            <!-- Workshop Gallery -->
            <WorkshopGallery />

            <!-- Testimonials & FAQs -->
            <section id="faqs" class="scroll-mt-20 border-t border-[#E2ECF4] bg-white py-16">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="grid gap-12 lg:grid-cols-12">
                        <div class="lg:col-span-5">
                            <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                                Parent Voices
                            </p>
                            <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1A3668]">
                                Loved by Filipino Families
                            </h2>

                            <div class="mt-6 space-y-4">
                                <blockquote
                                    v-for="item in testimonials"
                                    :key="item.id"
                                    class="rounded-3xl border border-[#DCE7F0] bg-[#F4F8FB] p-5 shadow-xs"
                                >
                                    <p class="text-sm leading-relaxed text-[#475569]">
                                        “{{ item.quote }}”
                                    </p>
                                    <footer class="mt-3 text-xs font-semibold text-[#0EA5A4]">
                                        {{ item.author_name }}
                                        <span v-if="item.relationship" class="font-normal text-[#64748B]">
                                            · {{ item.relationship }}
                                        </span>
                                    </footer>
                                </blockquote>
                            </div>
                        </div>

                        <div class="lg:col-span-7">
                            <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                                Frequently Asked Questions
                            </p>
                            <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1A3668]">
                                Everything Parents Ask Before Enrolling
                            </h2>

                            <div class="mt-6 space-y-3">
                                <div
                                    v-for="faq in previewFaqs"
                                    :key="faq.id"
                                    class="overflow-hidden rounded-2xl border border-[#DCE7F0] bg-white"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-[#1A3668]"
                                        @click="toggleFaq(faq.id)"
                                    >
                                        <span class="min-w-0">
                                            <span class="mb-1 block text-[10px] font-semibold tracking-wide text-[#0EA5A4] uppercase">{{ faq.category }}</span>
                                            {{ faq.question }}
                                        </span>
                                        <ChevronDown
                                            class="h-4 w-4 shrink-0 text-[#0EA5A4] transition-transform"
                                            :class="{ 'rotate-180': openFaqId === faq.id }"
                                        />
                                    </button>
                                    <div
                                        v-if="openFaqId === faq.id"
                                        class="border-t border-[#E2ECF4] px-5 py-4 text-sm leading-relaxed text-[#475569]"
                                    >
                                        <template v-for="(line, index) in faqAnswerLines(faq.answer)" :key="index">
                                            <ul v-if="isFaqBullet(line)" class="mb-2 list-disc space-y-1 pl-5 marker:text-[#1A3668]">
                                                <li>{{ faqBulletText(line) }}</li>
                                            </ul>
                                            <p v-else-if="isFaqHeading(line)" class="mb-2 font-semibold text-[#1A3668]">{{ line }}</p>
                                            <p v-else class="mb-2 last:mb-0">{{ line }}</p>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <button
                                v-if="faqs.length > FAQ_PREVIEW_LIMIT"
                                type="button"
                                class="mt-5 inline-flex items-center justify-center rounded-full border border-[#DCE7F0] bg-white px-5 py-2.5 text-sm font-semibold text-[#1A3668] transition hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                                @click="faqModalOpen = true"
                            >
                                View All FAQs ({{ faqs.length }})
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <section id="contact" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8">
                <div class="grid gap-10 rounded-[2rem] border border-[#DCE7F0] bg-white p-7 shadow-sm lg:grid-cols-12 lg:p-10">
                    <div class="lg:col-span-5">
                        <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                            Get in Touch
                        </p>
                        <h2 class="mt-1 text-3xl font-bold tracking-tight text-[#1A3668]">
                            Connect with Teacher Jacq
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-[#475569]">
                            Unsure which workshop fits your child best, or need help with GCash / bank transfer verification? Reach out through our official channels or email us directly.
                        </p>

                        <div class="mt-6 flex items-center gap-3 rounded-2xl bg-[#F4F8FB] p-4 text-sm">
                            <Mail class="h-5 w-5 shrink-0 text-[#0EA5A4]" />
                            <a
                                href="mailto:teacherjacq@ourlearningcornerslp.com"
                                class="font-medium text-[#1A3668] hover:text-[#0EA5A4]"
                            >
                                teacherjacq@ourlearningcornerslp.com
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <p class="text-xs font-semibold tracking-wider text-[#0EA5A4] uppercase">
                            Official Social Media & Community Channels
                        </p>
                        <h3 class="mt-1 text-lg font-bold text-[#1A3668]">
                            Follow & Message Us Online
                        </h3>

                        <div
                            v-if="socialLinks && socialLinks.length > 0"
                            class="mt-4 grid gap-3 sm:grid-cols-2"
                        >
                            <a
                                v-for="link in socialLinks"
                                :key="link.id"
                                :href="link.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="group flex items-center justify-between gap-3 rounded-2xl border border-[#DCE7F0] bg-[#F4F8FB] p-4 transition hover:border-[#0EA5A4] hover:bg-[#E6F7F7]/50"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-[#0EA5A4] shadow-xs transition group-hover:bg-[#0EA5A4] group-hover:text-white">
                                        <Share2 class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold tracking-wider text-[#0EA5A4] uppercase">
                                            {{ link.platform }}
                                        </p>
                                        <p class="truncate text-sm font-semibold text-[#1A3668]">
                                            {{ link.label }}
                                        </p>
                                    </div>
                                </div>
                                <ExternalLink class="h-4 w-4 shrink-0 text-[#64748B] transition group-hover:text-[#0EA5A4]" />
                            </a>
                        </div>

                        <div
                            v-else
                            class="mt-4 flex items-center gap-3 rounded-2xl border border-dashed border-[#DCE7F0] bg-[#F4F8FB] p-6 text-sm text-[#475569]"
                        >
                            <Globe class="h-5 w-5 shrink-0 text-[#0EA5A4]" />
                            <span>
                                Social media channels will be listed here soon. In the meantime, you can email us at
                                <a href="mailto:teacherjacq@ourlearningcornerslp.com" class="font-semibold text-[#0EA5A4] hover:underline">
                                    teacherjacq@ourlearningcornerslp.com
                                </a>.
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-[#E2ECF4] bg-white py-10 text-sm text-[#475569]">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
                <div>
                    <p class="font-semibold text-[#1A3668]">
                        Our Learning Corner — “A Safe Space to Grow”
                    </p>
                    <p class="mt-1 text-xs">
                        Accepted Payments via PayMongo: GCash · Maya · QR Ph / Online Banking · Visa / Mastercard
                    </p>
                    <p class="mt-1 text-xs text-[#64748B]">
                        © {{ new Date().getFullYear() }} Our Learning Corner SLP. All rights reserved.
                    </p>
                </div>

                <div class="flex flex-col gap-4">
                    <nav aria-label="Footer navigation" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium">
                        <a href="#workshops" class="hover:text-[#0EA5A4]">Workshops</a>
                        <a href="#how-it-works" class="hover:text-[#0EA5A4]">How It Works</a>
                        <a href="#about" class="hover:text-[#0EA5A4]">About Teacher Jacq</a>
                        <a href="#workshop-gallery" class="hover:text-[#0EA5A4]">Gallery</a>
                        <a href="#faqs" class="hover:text-[#0EA5A4]">FAQs</a>
                        <a href="#contact" class="hover:text-[#0EA5A4]">Contact</a>
                        <Link :href="login()" class="font-semibold text-[#0EA5A4] hover:underline">
                            Parent Login
                        </Link>
                    </nav>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-[#E2ECF4] pt-3 text-xs">
                        <span class="font-semibold text-[#1A3668]">Policies</span>
                        <a :href="privacyPolicyUrl" target="_blank" rel="noopener noreferrer" class="hover:text-[#0EA5A4]">
                            Privacy Policy
                        </a>
                        <a :href="termsAndConditionsUrl" target="_blank" rel="noopener noreferrer" class="hover:text-[#0EA5A4]">
                            Terms &amp; Conditions
                        </a>
                        <a :href="cancellationPolicyUrl" target="_blank" rel="noopener noreferrer" class="hover:text-[#0EA5A4]">
                            Cancellation Policy
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <Dialog :open="faqModalOpen" @update:open="faqModalOpen = $event">
            <DialogContent class="max-h-[85vh] overflow-hidden border-[#DCE7F0] bg-[#F4F8FB] p-0 sm:max-w-3xl">
                <DialogHeader class="border-b border-[#E2ECF4] bg-white px-6 py-5">
                    <DialogTitle class="text-[#1A3668]">Frequently Asked Questions</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Browse all parent questions and answers by category.
                    </DialogDescription>
                </DialogHeader>

                <div class="max-h-[65vh] overflow-y-auto px-6 py-5">
                    <label class="mb-4 block">
                        <span class="mb-1 block text-xs font-semibold text-[#1A3668]">Category</span>
                        <select
                            v-model="faqCategoryFilter"
                            class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2.5 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none sm:max-w-xs"
                        >
                            <option v-for="category in faqCategories" :key="category" :value="category">{{ category }}</option>
                        </select>
                    </label>

                    <div v-if="filteredModalFaqs.length > 0" class="space-y-3">
                        <div
                            v-for="faq in filteredModalFaqs"
                            :key="faq.id"
                            class="overflow-hidden rounded-2xl border border-[#DCE7F0] bg-white"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-[#1A3668]"
                                @click="toggleFaq(faq.id)"
                            >
                                <span class="min-w-0">
                                    <span class="mb-1 block text-[10px] font-semibold tracking-wide text-[#0EA5A4] uppercase">{{ faq.category }}</span>
                                    {{ faq.question }}
                                </span>
                                <ChevronDown
                                    class="h-4 w-4 shrink-0 text-[#0EA5A4] transition-transform"
                                    :class="{ 'rotate-180': openFaqId === faq.id }"
                                />
                            </button>
                            <div
                                v-if="openFaqId === faq.id"
                                class="border-t border-[#E2ECF4] px-5 py-4 text-sm leading-relaxed text-[#475569]"
                            >
                                <template v-for="(line, index) in faqAnswerLines(faq.answer)" :key="index">
                                    <ul v-if="isFaqBullet(line)" class="mb-2 list-disc space-y-1 pl-5 marker:text-[#1A3668]">
                                        <li>{{ faqBulletText(line) }}</li>
                                    </ul>
                                    <p v-else-if="isFaqHeading(line)" class="mb-2 font-semibold text-[#1A3668]">{{ line }}</p>
                                    <p v-else class="mb-2 last:mb-0">{{ line }}</p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <p v-else class="rounded-2xl border border-dashed border-[#DCE7F0] bg-white px-6 py-10 text-center text-sm text-[#475569]">
                        No FAQs match this category.
                    </p>
                </div>
            </DialogContent>
        </Dialog>

        <CheckoutModal
            :workshop="selectedWorkshop"
            :payment-methods="availablePaymentMethods"
            :paymongo-enabled="paymongoEnabled"
            :payment-mode="paymentMode"
            @close="selectedWorkshop = null"
        />

        <OrderPaymentModal
            :order-popup="activeOrderPopup"
            @close="activeOrderPopup = null"
        />
    </div>
</template>
