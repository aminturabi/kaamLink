import { Link, router, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import type { PropsWithChildren } from 'react';
import { useEffect } from 'react';
import { BrandLogo } from '@/components/BrandLogo';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/useTranslation';
import type { SharedPageProps } from '@/types';

export function AppLayout({ children }: PropsWithChildren) {
    const { auth } = usePage<SharedPageProps>().props;
    const { t, locale, dir, brand } = useTranslation();

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = dir;
    }, [locale, dir]);

    return (
        <DirectionProvider dir={dir}>
            <div dir={dir} className="flex min-h-screen flex-col bg-[#EAF3F8] text-[#142B45]">
                <header className="sticky top-0 z-30 border-b border-[#64748B]/20 bg-white/95 backdrop-blur">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                        <Link href="/" className="focus:outline-none">
                            <BrandLogo />
                        </Link>

                        <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                            <LanguageSwitcher />

                            {auth.user ? (
                                <>
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/dashboard">{t('nav.dashboard')}</Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => router.post('/logout')}
                                    >
                                        {t('nav.logout')}
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button asChild variant="ghost" size="sm">
                                        <Link href="/login">{t('nav.login')}</Link>
                                    </Button>
                                    <Button asChild variant="teal" size="sm">
                                        <Link href="/register">{t('nav.register')}</Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                <main className="flex-1">{children}</main>

                <footer className="border-t border-[#64748B]/20 bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-[#64748B] sm:flex-row sm:px-6 lg:px-8">
                        <BrandLogo compact showTagline />
                        <p>
                            © {new Date().getFullYear()} {brand.name} ({brand.name_ur}). {t('footer.rights')}
                        </p>
                    </div>
                </footer>
            </div>
        </DirectionProvider>
    );
}
