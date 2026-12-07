import { usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

interface BrandLogoProps {
    showTagline?: boolean;
    compact?: boolean;
}

export function BrandLogo({ showTagline = false, compact = false }: BrandLogoProps) {
    const { brand, locale } = usePage<SharedPageProps>().props;
    const isRtlLocale = locale === 'ur' || locale === 'ps';

    return (
        <div className="inline-flex items-center gap-2.5">
            <svg
                width="36"
                height="36"
                viewBox="0 0 36 36"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
                className="shrink-0"
            >
                <rect width="36" height="36" rx="9" fill="#142B45" />
                <path
                    d="M11 18.5C11 14.9101 13.9101 12 17.5 12H19.5C21.9853 12 24 14.0147 24 16.5C24 18.9853 21.9853 21 19.5 21H17"
                    stroke="#FFFFFF"
                    strokeWidth="2.5"
                    strokeLinecap="round"
                />
                <path
                    d="M25 17.5C25 21.0899 22.0899 24 18.5 24H16.5C14.0147 24 12 21.9853 12 19.5C12 17.0147 14.0147 15 16.5 15H19"
                    stroke="#16A6A1"
                    strokeWidth="2.5"
                    strokeLinecap="round"
                />
            </svg>
            <div className="flex flex-col leading-tight">
                <span className="text-lg font-bold tracking-tight text-[#142B45]">
                    {isRtlLocale ? brand.name_ur : brand.name}
                    {!compact && (
                        <span className="ms-1.5 text-sm font-semibold text-[#16A6A1]">
                            {isRtlLocale ? brand.name : brand.name_ur}
                        </span>
                    )}
                </span>
                {showTagline && <span className="text-xs text-[#64748B]">{brand.tagline}</span>}
            </div>
        </div>
    );
}
