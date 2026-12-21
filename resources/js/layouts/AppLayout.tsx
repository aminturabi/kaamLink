import { Link, router, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import type { PropsWithChildren } from 'react';
import { useEffect } from 'react';
import { BrandLogo } from '@/components/BrandLogo';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { NotificationBell } from '@/components/NotificationBell';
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

                        <nav className="hidden items-center gap-1 md:flex" aria-label="Main">
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/workers">{t('nav.workers')}</Link>
                            </Button>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/categories">{t('nav.categories')}</Link>
                            </Button>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/about">{t('nav.about')}</Link>
                            </Button>
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/requests">{t('nav.my_requests')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/notifications">{t('nav.notifications')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/complaints">{t('nav.complaints')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/security">{t('nav.security')}</Link>
                                </Button>
                            )}
                            {auth.user?.roles?.includes('worker') && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/worker/earnings">{t('nav.earnings')}</Link>
                                </Button>
                            )}
                        </nav>

                        <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                            <LanguageSwitcher />

                            {auth.user && <NotificationBell />}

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

                    {/* Mobile navigation: the desktop nav is hidden below md,
                        so without this row the authed links (requests,
                        notifications, complaints, earnings) are unreachable
                        on a phone. Same links, wrapping row, md:hidden. */}
                    <nav className="border-t border-[#64748B]/15 md:hidden" aria-label="Main mobile">
                        <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-1 px-4 py-2 sm:px-6">
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/workers">{t('nav.workers')}</Link>
                            </Button>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/categories">{t('nav.categories')}</Link>
                            </Button>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/about">{t('nav.about')}</Link>
                            </Button>
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/requests">{t('nav.my_requests')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/notifications">{t('nav.notifications')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/complaints">{t('nav.complaints')}</Link>
                                </Button>
                            )}
                            {auth.user && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/security">{t('nav.security')}</Link>
                                </Button>
                            )}
                            {auth.user?.roles?.includes('worker') && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/worker/earnings">{t('nav.earnings')}</Link>
                                </Button>
                            )}
                        </div>
                    </nav>
                </header>

                <main className="flex-1">{children}</main>

                <footer className="border-t border-[#64748B]/20 bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 text-xs text-[#64748B] sm:px-6 lg:px-8">
                        <div className="flex flex-wrap items-center gap-x-5 gap-y-2">
                            <Link href="/workers" className="hover:text-[#142B45]">
                                {t('nav.workers')}
                            </Link>
                            <Link href="/categories" className="hover:text-[#142B45]">
                                {t('nav.categories')}
                            </Link>
                            <Link href="/about" className="hover:text-[#142B45]">
                                {t('nav.about')}
                            </Link>
                            <Link href="/contact" className="hover:text-[#142B45]">
                                {t('nav.contact')}
                            </Link>
                            <Link href="/privacy" className="hover:text-[#142B45]">
                                {t('nav.privacy')}
                            </Link>
                            <Link href="/terms" className="hover:text-[#142B45]">
                                {t('nav.terms')}
                            </Link>
                        </div>
                        <div className="flex flex-col items-center justify-between gap-2 sm:flex-row">
                            <BrandLogo compact showTagline />
                            <p>
                                © {new Date().getFullYear()} {brand.name} ({brand.name_ur}). {t('footer.rights')}
                            </p>
                        </div>
                    </div>
                </footer>
            </div>
        </DirectionProvider>
    );
}
