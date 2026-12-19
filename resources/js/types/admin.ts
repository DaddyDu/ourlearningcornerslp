export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export type AdminModuleKey =
    | 'overview'
    | 'reviews'
    | 'workshops'
    | 'materials'
    | 'orders'
    | 'forms'
    | 'social_links'
    | 'faqs'
    | 'parent_access'
    | 'users'
    | 'activity_logs';

export interface AdminModulePermissions {
    read: boolean;
    write: boolean;
    update: boolean;
    delete: boolean;
}

export type AdminPermissionsMap = Record<AdminModuleKey, AdminModulePermissions>;

export interface AdminParentAccessItem {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    email_verified_at: string | null;
    is_locked: boolean;
    enrollments_count: number;
    created_at: string | null;
}

export interface AdminSocialLinkItem {
    id: number;
    platform: string;
    label: string;
    url: string;
    is_active: boolean;
    sort_order: number;
}

export interface AdminFaqItem {
    id: number;
    question: string;
    answer: string;
    category: string;
    is_published: boolean;
    sort_order: number;
}

export interface AdminPaymentControl {
    mode: 'gateway' | 'qr_manual';
    paymongo_configured: boolean;
    qr_label: string | null;
    qr_account_name: string | null;
    qr_account_number: string | null;
    qr_instructions: string | null;
    qr_image_url: string | null;
}

export interface AdminUserItem {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'admin' | 'parent';
    is_super_admin: boolean;
    email_verified: boolean;
    email_verified_at: string | null;
    admin_permissions: AdminPermissionsMap | null;
    created_at: string | null;
}

export interface AdminActivityLogItem {
    id: number;
    user_name: string;
    user_email: string | null;
    module: string;
    action: string;
    description: string;
    ip_address: string | null;
    created_at: string | null;
}

export interface AdminDatabaseTableItem {
    name: string;
    label: string;
    description: string;
    rows: number;
}

export interface AdminFilters {
    search: string;
    stage: string;
    group: string;
    material_workshop: string;
    material_search: string;
    order_search: string;
    order_status: string;
    user_search: string;
    user_role: string;
    parent_search: string;
    log_search: string;
    log_module: string;
    log_action: string;
    workshop_id?: number | null;
    session_id: number | null;
}

export interface AdminSessionOverview {
    workshop_id?: number | null;
    session_id: number | null;
    participants: PaginatedData<AdminEnrollmentItem>;
    materials: PaginatedData<AdminMaterialItem>;
}

export interface AdminKpis {
    total_revenue: number;
    active_enrollments: number;
    pending_reviews: number;
    active_cohorts: number;
    pipeline: {
        stage_1: number;
        stage_2: number;
        stage_3: number;
    };
}

export interface AdminEnrollmentAnswer {
    question_id: number;
    question_text: string;
    field_type?: string;
    value: string;
    file_url?: string | null;
    is_video?: boolean;
    is_image?: boolean;
}

export interface AdminEnrollmentItem {
    id: number;
    onboarding_stage: 1 | 2 | 3;
    is_recorded_seminar?: boolean;
    user_name: string;
    user_email: string;
    user_phone: string | null;
    workshop_id: number;
    workshop_title: string;
    recording_access_days: number;
    workshop_group_id: number | null;
    group_name: string | null;
    screening_submitted_at: string | null;
    group_assigned_at: string | null;
    recording_expires_at: string | null;
    admin_notes: string | null;
    answers: AdminEnrollmentAnswer[];
}

export interface AdminGroupItem {
    id: number;
    workshop_id: number;
    name: string;
    capacity: number;
    enrollments_count: number;
    remaining_slots: number;
}

export interface AdminSessionItem {
    id: number;
    workshop_id: number;
    workshop_group_id: number | null;
    group_name: string;
    session_number: number;
    title: string;
    starts_at: string;
    ends_at: string;
    starts_label: string;
    join_opens_minutes_before: number;
    meeting_url: string | null;
    recording_url: string | null;
    recording_available_at: string | null;
}

export interface AdminQuestionItem {
    id: number;
    workshop_id: number;
    question_text: string;
    field_type: 'text' | 'textarea' | 'select' | 'radio' | 'checkbox' | 'file';
    options: string[];
    is_required: boolean;
    sort_order: number;
}

export interface AdminVariantItem {
    id: number;
    workshop_id: number;
    name: string;
    description: string | null;
    price: number;
    discounted_price: number | null;
    access_days: number;
    is_active: boolean;
    sort_order: number;
}

export interface AdminWorkshopItem {
    id: number;
    title: string;
    slug: string;
    subtitle: string;
    category: string;
    description: string;
    price: number;
    currency: string;
    recording_access_days: number;
    is_featured: boolean;
    is_active: boolean;
    variants: AdminVariantItem[];
    groups: AdminGroupItem[];
    sessions: AdminSessionItem[];
    screening_questions: AdminQuestionItem[];
}

export interface AdminMaterialItem {
    id: number;
    workshop_id: number;
    workshop_title: string;
    workshop_group_id: number | null;
    group_name: string;
    type: 'handout' | 'resource_link' | 'recording';
    title: string;
    description: string | null;
    file_path: string | null;
    external_url: string | null;
    is_published: boolean;
    saved_count: number;
    upload_status?: 'uploading' | 'processing' | 'ready' | 'failed';
    upload_error?: string | null;
}

export interface AdminFreeResourceItem {
    id: number;
    type: 'free_seminar' | 'free_printable' | 'professional_support';
    title: string;
    description: string | null;
    file_path: string | null;
    external_url: string | null;
    button_label: string | null;
    is_published: boolean;
    sort_order: number;
    stream_url: string | null;
    download_url: string | null;
    upload_status?: 'uploading' | 'processing' | 'ready' | 'failed';
    upload_error?: string | null;
}

export interface AdminOrderItem {
    id: number;
    reference_number: string;
    user_name: string;
    user_email: string;
    workshop_title: string;
    amount: number;
    currency: string;
    payment_method: string;
    status: 'pending' | 'paid' | 'failed' | 'refunded';
    paid_at: string | null;
    created_at: string | null;
    has_enrollment: boolean;
}
