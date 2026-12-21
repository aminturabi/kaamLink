import { Link, router, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import {
    Banknote,
    BarChart3,
    Briefcase,
    CalendarCheck,
    ClipboardList,
    Flag,
    FolderKanban,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    ScrollText,
    Settings,
    Star,
    UserCog,
    Users,
    Wallet,
    X,
} from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { useEffect, useState } from 'react';
import { BrandLogo } from '@/components/BrandLogo';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { NotificationBell } from '@/components/NotificationBell';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/useTranslation';
import type { SharedPageProps } from '@/types';

export function AdminLayout({ children }: PropsWithChildren) {
    const { auth, flash } = usePage<SharedPageProps>().props;
    const { t, locale, dir } = useTranslation();
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = dir;
    }, [locale, dir]);

    const permissions = auth.user?.permissions ?? [];
    const roles = auth.user?.roles ?? [];
    const isSuperAdmin = roles.includes('super_admin');
    const can = (perm: string) => isSuperAdmin || permissions.includes(perm);

    const navItems = [
        { label: t('admin.nav.overview'), href: '/admin', icon: LayoutDashboard, show: true },
        {
            label: t('admin.nav.users'),
            href: '/admin/users',
            icon: UserCog,
            show: can('staff.manage'),
        },
        {
            label: t('admin.nav.locations'),
            href: '/admin/locations',
            icon: MapPin,
            show: can('locations.manage'),
        },
        {
            label: t('admin.nav.categories'),
            href: '/admin/occupation-categories',
            icon: FolderKanban,
            show: can('occupations.manage'),
        },
        {
            label: t('admin.nav.occupations'),
            href: '/admin/occupations',
            icon: Briefcase,
            show: can('occupations.manage'),
        },
        {
            label: t('admin.nav.workers'),
            href: '/admin/workers',
            icon: Users,
            show: can('workers.verify'),
        },
        {
            label: t('admin.nav.requests'),
            href: '/admin/requests',
            icon: ClipboardList,
            show: can('bookings.manage'),
        },
        {
            label: t('admin.nav.bookings'),
            href: '/admin/bookings',
            icon: CalendarCheck,
            show: can('bookings.manage'),
        },
        {
            label: t('admin.nav.reviews'),
            href: '/admin/reviews',
            icon: Star,
            show: can('reviews.moderate'),
        },
        {
            label: t('admin.nav.complaints'),
            href: '/admin/complaints',
            icon: Flag,
            show: can('complaints.manage'),
        },
        {
            label: t('admin.nav.finance'),
            href: '/admin/finance',
            icon: Wallet,
            show: can('commissions.manage'),
        },
        {
            label: t('admin.nav.settlements'),
            href: '/admin/settlements',
            icon: Banknote,
            show: can('settlements.record'),
        },
        {
            label: t('admin.nav.audit_logs'),
            href: '/admin/audit-logs',
            icon: ScrollText,
            show: can('reports.view'),
        },
        {
            label: t('admin.nav.reports'),
            href: '/admin/reports',
            icon: BarChart3,
            show: can('reports.view'),
        },
        {
            label: t('admin.nav.settings'),
            href: '/admin/settings',
            icon: Settings,
            show: can('commissions.manage'),
        },
    ].filter((item) => item.show);

    const currentUrl = typeof window !== 'undefined' ? window.location.pathname : '';

    const sidebarContent = (
        <div className="flex h-full flex-col bg-[#142B45] text-white">
            <div className="flex items-center justify-between border-b border-white/10 px-4 py-4">
                <Link href="/admin" className="rounded-lg bg-white px-2.5 py-1.5">
                    <BrandLogo compact />
                </Link>
                <button
                    type="button"
                    onClick={() => setMobileOpen(false)}
                    className="rounded-lg p-1.5 text-white/80 hover:bg-white/10 lg:hidden"
                    aria-label="Close sidebar"
                >
                    <X className="h-5 w-5" />
                </button>
            </div>

            <nav className="flex-1 space-y-1 px-3 py-4">
                {navItems.map((item) => {
                    const Icon = item.icon;
                    const isActive =
                        item.href === '/admin'
                            ? currentUrl === '/admin'
                            : currentUrl.startsWith(item.href);

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            onClick={() => setMobileOpen(false)}
                            className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors ${
                                isActive
                                    ? 'bg-[#16A6A1] text-white'
                                    : 'text-[#EAF3F8]/85 hover:bg-white/10 hover:text-white'
                            }`}
                        >
                            <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{item.label}</span>
                        </Link>
                    );
                })}
            </nav>

            <div className="border-t border-white/10 p-3">
                <Link
                    href="/"
                    className="block rounded-lg px-3 py-2 text-xs text-[#EAF3F8]/80 hover:bg-white/10 hover:text-white"
                >
                    {t('admin.nav.public_site')}
                </Link>
            </div>
        </div>
    );

    return (
        <DirectionProvider dir={dir}>
            <div dir={dir} className="flex min-h-screen bg-[#EAF3F8] text-[#142B45]">
                <aside className="hidden w-64 shrink-0 lg:block">{sidebarContent}</aside>

                {mobileOpen && (
                    <div className="fixed inset-0 z-40 flex lg:hidden">
                        <div className="w-64 shrink-0 shadow-xl">{sidebarContent}</div>
                        <button
                            type="button"
                            className="flex-1 bg-black/40"
                            onClick={() => setMobileOpen(false)}
                            aria-label="Backdrop"
                        />
                    </div>
                )}

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="sticky top-0 z-20 border-b border-[#64748B]/20 bg-white">
                        <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setMobileOpen(true)}
                                    className="rounded-lg border border-[#64748B]/25 p-2 text-[#142B45] hover:bg-[#EAF3F8] lg:hidden"
                                    aria-label="Open menu"
                                >
                                    <Menu className="h-4 w-4" />
                                </button>
                                <span className="text-sm font-semibold text-[#142B45]">
                                    {t('admin.title')}
                                </span>
                            </div>

                            <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                                <LanguageSwitcher />
                                <NotificationBell />
                                <span className="hidden text-xs font-medium text-[#64748B] sm:inline">
                                    {auth.user?.name}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => router.post('/logout')}
                                >
                                    <LogOut className="h-4 w-4" aria-hidden="true" />
                                    <span className="hidden sm:inline">{t('nav.logout')}</span>
                                </Button>
                            </div>
                        </div>
                    </header>

                    <main className="flex-1 p-4 sm:p-6 lg:p-8">
                        {flash?.success && (
                            <div className="mb-4 rounded-lg border border-[#16A6A1]/30 bg-[#16A6A1]/10 px-4 py-3 text-sm font-medium text-[#142B45]">
                                {flash.success}
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                                {flash.error}
                            </div>
                        )}
                        {children}
                    </main>
                </div>
            </div>
        </DirectionProvider>
    );
}
