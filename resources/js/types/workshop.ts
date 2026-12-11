export interface PublicWorkshopGroup {
    id: number;
    name: string;
    remaining_slots: number;
}

export interface PublicWorkshopVariant {
    id: number;
    name: string;
    description: string | null;
    price: number;
    discounted_price: number | null;
    access_days: number;
}

export interface PublicWorkshop {
    id: number;
    title: string;
    slug: string;
    subtitle: string;
    category: string;
    description: string;
    price: number;
    currency: string;
    recording_access_days: number;
    is_featured?: boolean;
    remaining_slots: number | null;
    next_session_label?: string;
    session_lines?: string[];
    session_time_label?: string | null;
    variants?: PublicWorkshopVariant[];
    groups?: PublicWorkshopGroup[];
}

export interface FaqItem {
    id: number;
    question: string;
    answer: string;
}

export interface TestimonialItem {
    id: number;
    author_name: string;
    relationship: string | null;
    quote: string;
}

export interface PaymentMethodOption {
    value: string;
    label: string;
    description: string;
}
