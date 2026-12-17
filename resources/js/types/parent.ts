export interface ScreeningQuestionItem {
    id: number;
    question_text: string;
    field_type: 'text' | 'textarea' | 'select' | 'radio' | 'checkbox' | 'file';
    options: string[];
    is_required: boolean;
}

export interface ParentEnrollment {
    id: number;
    onboarding_stage: 1 | 2 | 3;
    is_recorded_seminar?: boolean;
    workshop: {
        id: number;
        title: string;
        slug: string;
        category: string;
        recording_access_days: number;
    };
    registration_status: string;
    screening_status: 'required' | 'under_review' | 'completed';
    screening_submitted_at: string | null;
    assigned_group: {
        id: number;
        name: string;
        assigned_at: string | null;
    } | null;
    recording_access: {
        duration_label: string;
        expires_at: string | null;
        is_active: boolean;
    } | null;
    screening_questions: ScreeningQuestionItem[];
}

export interface WorkshopSessionItem {
    id: number;
    session_number: number;
    title: string;
    date_label: string;
    day_label: string;
    time_label: string;
    status: 'live' | 'upcoming' | 'completed';
    can_join: boolean;
    join_opens_at_label: string;
    recording_available: boolean;
    recording_url: string | null;
}

export interface LearningMaterialItem {
    id: number;
    type: 'handout' | 'resource_link' | 'recording';
    title: string;
    description: string | null;
    is_locked: boolean;
    lock_reason: string | null;
    has_file: boolean;
    is_video?: boolean;
    stream_url?: string | null;
    download_url: string | null;
    external_url: string | null;
    is_saved: boolean;
}

export interface ParentOrderItem {
    id: number;
    reference_number: string;
    workshop_title: string;
    workshop_slug: string;
    workshop_category: string;
    recording_access_days: number;
    variant_name: string | null;
    amount: number;
    currency: string;
    payment_method: string;
    payment_method_label: string;
    status: 'pending' | 'paid' | 'failed' | 'refunded';
    gateway_transaction_id: string | null;
    has_enrollment: boolean;
    paid_at: string | null;
    created_at: string | null;
}
