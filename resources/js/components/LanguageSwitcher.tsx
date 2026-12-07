import { router, usePage } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import type { LocaleCode, SharedPageProps } from '@/types';

export function LanguageSwitcher() {
    const { locale, supportedLocales } = usePage<SharedPageProps>().props;

    const handleChange = (nextLocale: LocaleCode) => {
        if (nextLocale === locale) return;

        const nextDir = supportedLocales[nextLocale]?.dir ?? 'ltr';
        document.documentElement.lang = nextLocale;
        document.documentElement.dir = nextDir;

        router.post(
            '/locale',
            { locale: nextLocale },
            {
                preserveScroll: true,
                preserveState: false,
            },
        );
    };

    return (
        <div className="inline-flex items-center gap-1 rounded-lg border border-[#64748B]/25 bg-white p-1">
            <Globe className="ms-1.5 h-4 w-4 text-[#64748B]" aria-hidden="true" />
            {(Object.keys(supportedLocales) as LocaleCode[]).map((code) => {
                const active = code === locale;
                return (
                    <button
                        key={code}
                        type="button"
                        onClick={() => handleChange(code)}
                        className={`rounded-md px-2 py-1 text-xs font-medium transition-colors ${
                            active
                                ? 'bg-[#142B45] text-white'
                                : 'text-[#64748B] hover:bg-[#EAF3F8] hover:text-[#142B45]'
                        }`}
                        aria-pressed={active}
                    >
                        {supportedLocales[code].native}
                    </button>
                );
            })}
        </div>
    );
}
