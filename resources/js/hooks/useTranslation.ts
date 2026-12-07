import { usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

export function useTranslation() {
    const { translations, locale, dir, brand } = usePage<SharedPageProps>().props;

    const t = (key: string, fallback?: string): string => {
        return translations?.[key] ?? fallback ?? key;
    };

    return { t, locale, dir, brand };
}
