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
