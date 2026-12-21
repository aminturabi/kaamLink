export type LocaleCode = 'en' | 'ur' | 'ps';
export type TextDirection = 'ltr' | 'rtl';

export interface BrandConfig {
    name: string;
    name_ur: string;
    tagline: string;
    colors: {
        navy: string;
        teal: string;
        white: string;
        light_blue: string;
        slate: string;
    };
}

export interface LocaleInfo {
    label: string;
    native: string;
    dir: TextDirection;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    preferred_locale: LocaleCode;
    roles: string[];
    permissions: string[];
    // Phase 6: unread database-notification count for the bell.
    unread_notifications_count?: number;
}

export interface SharedPageProps {
    brand: BrandConfig;
    locale: LocaleCode;
    dir: TextDirection;
    supportedLocales: Record<LocaleCode, LocaleInfo>;
    translations: Record<string, string>;
    auth: {
        user: AuthUser | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
    };
    [key: string]: unknown;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface LocalizedNamed {
    name_en: string;
    name_ur: string | null;
    name_ps: string | null;
}

export function localizedName(item: LocalizedNamed, locale: LocaleCode): string {
    if (locale === 'ur') return item.name_ur || item.name_en;
    if (locale === 'ps') return item.name_ps || item.name_ur || item.name_en;
    return item.name_en;
}

// Public website (Phase 4). These shapes come only from
// WorkerProfile::toPublicArray() — they never contain phone, email,
// addresses, or verification documents.
export interface PublicOccupationRef {
    id: number;
    slug: string;
    name: string;
    is_primary: boolean;
}

export interface PublicLocationRef {
    id: number;
    slug: string;
    name: string;
    type: string;
    is_primary: boolean;
}

export interface PublicWorker {
    id: number;
    display_name: string;
    headline: string | null;
    bio: string | null;
    experience_years: number;
    availability_status: string;
    average_rating: string;
    total_completed_jobs: number;
    reviews_count: number;
    occupations: PublicOccupationRef[];
    locations: PublicLocationRef[];
}

export interface PublicCategory {
    id: number;
    slug: string;
    name: string;
    description?: string | null;
    icon?: string | null;
    occupations_count?: number;
    published_workers_count?: number;
}

export interface PublicOccupation {
    id: number;
    slug: string;
    name: string;
    description?: string | null;
    is_featured?: boolean;
    published_workers_count?: number;
    category?: { id: number; slug: string; name: string } | null;
}

export interface PublicLocation {
    id: number;
    slug: string;
    name: string;
    type: string;
    published_workers_count?: number;
}

// Phase 5 — Service Requests & Bookings. These shapes come only from the
// viewer-scoped DTOs (ServiceRequest::toArrayFor / Booking::toArrayFor):
// address and phone/email are present only when the viewer is allowed to
// see them, otherwise null.
export interface ServiceRequestItem {
    id: number;
    request_number: string;
    title: string;
    description: string;
    status: string;
    preferred_date: string | null;
    preferred_time_slot: string | null;
    occupation: { id: number; name: string } | null;
    location: { id: number; name: string } | null;
    preferred_worker: { id: number; display_name: string } | null;
    address_summary: string | null;
    customer: { name: string; phone: string | null; email: string | null } | null;
    has_attachments: boolean | null;
    created_at: string | null;
}

export interface BookingItem {
    id: number;
    booking_number: string;
    status: string;
    scheduled_at: string | null;
    quoted_amount: string | null;
    final_amount: string | null;
    customer_notes: string | null;
    admin_notes: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    occupation: { id: number; name: string } | null;
    location: { id: number; name: string } | null;
    customer: { id: number; name: string; phone: string | null; email: string | null } | null;
    worker: { id: number; display_name: string; phone: string | null; email: string | null } | null;
    service_request: {
        id: number;
        request_number: string;
        title: string;
        description: string;
        address_summary: string | null;
    } | null;
    created_at: string | null;
}

export interface BookingHistoryItem {
    id: number;
    from_status: string | null;
    to_status: string;
    changed_by: string | null;
    note: string | null;
    created_at: string | null;
}

export interface RequestAttachmentItem {
    id: number;
    original_name: string;
    mime_type: string;
    size_kb: number;
    created_at: string | null;
}

// Phase 6 — Communication & Notifications. Notification payloads carry
// translation keys + safe identifiers only (never phone/email/address).
export interface NotificationItem {
    id: string;
    kind: string;
    title_key: string;
    body_key: string;
    params: Record<string, string | number | null>;
    target_type: string | null;
    target_id: number | null;
    booking_number: string | null;
    request_number: string | null;
    read_at: string | null;
    created_at: string | null;
}

export interface MessageItem {
    id: number;
    sender_id: number;
    sender_name: string | null;
    sender_role: 'customer' | 'worker';
    body: string;
    read_at: string | null;
    created_at: string | null;
}

export interface ConversationInfo {
    id: number;
    can_send: boolean;
}

// Phase 7 — Reviews & Complaints. Review payloads carry only the
// reviewer's display name (never phone/email/address); complaint
// payloads are participant/admin only and never public.
export interface ReviewItem {
    id: number;
    booking_number: string | null;
    reviewer_name: string | null;
    rating: number;
    comment: string | null;
    worker_reply: string | null;
    worker_reply_at: string | null;
    created_at: string | null;
    is_hidden?: boolean;
    worker_name?: string | null;
}

export interface ComplaintItem {
    id: number;
    booking_id: number;
    booking_number: string | null;
    filed_by_name: string | null;
    category: string;
    description: string;
    status: string;
    admin_notes: string | null;
    resolved_at: string | null;
    created_at: string | null;
}

// Phase 8 — Commission & Financial Settlements. Amounts from the
// ledger arrive as strings (decimal casts); summary totals are
// numbers. A settlement collects commission the worker owes the
// platform (cash-first) — it is not a payout to the worker.
export interface CommissionEntryItem {
    id: number;
    booking_id: number;
    booking_number: string | null;
    entry_type: string;
    gross_amount: string;
    commission_rate: string | null;
    commission_amount: string;
    worker_amount: string;
    settled_amount: string;
    outstanding_amount: number;
    reverses_transaction_id: number | null;
    notes: string | null;
    created_at: string | null;
}

export interface BookingPaymentItem {
    id: number;
    booking_id: number;
    amount: string;
    method: string;
    reference: string | null;
    notes: string | null;
    recorded_by_name: string | null;
    received_at: string | null;
    created_at: string | null;
}

export interface BookingFinance {
    commission?: CommissionEntryItem | null;
    reversal?: CommissionEntryItem | null;
    payments: BookingPaymentItem[];
}

export interface CommissionRuleItem {
    id: number;
    name: string;
    scope: string;
    occupation_category_id: number | null;
    category_name: string | null;
    location_id: number | null;
    location_name: string | null;
    percentage: string;
    effective_from: string | null;
    effective_to: string | null;
    is_active: boolean;
    created_by_name: string | null;
    created_at: string | null;
}

export interface FinanceSummary {
    gross_amount: number;
    commission_amount: number;
    worker_amount: number;
    commission_owed: number;
    commission_collected: number;
    entries_count: number;
    completed_bookings_with_commission?: number;
    unsettled_entries_count?: number;
}

export interface SettlementListItem {
    id: number;
    settlement_number: string;
    worker_profile_id: number;
    worker_name: string | null;
    status: string;
    total_amount: string;
    paid_amount: string;
    remaining_amount: number;
    collected_by_name: string | null;
    reference: string | null;
    notes: string | null;
    paid_at: string | null;
    items: { id: number; commission_transaction_id: number; booking_number: string | null; amount_applied: string }[];
    payments: { id: number; amount: string; reference: string | null; notes: string | null; collected_by_name: string | null; received_at: string | null; created_at: string | null }[];
    created_at: string | null;
}
