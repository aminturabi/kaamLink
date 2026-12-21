import { Head, Link } from '@inertiajs/react';
import { Banknote, CalendarCheck, Flag, Users } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';

export default function ReportsIndex({ canViewFinance }: { canViewFinance: boolean }) {
    const { t, brand } = useTranslation();

    const reports = [
        {
            label: t('admin.reports.bookings'),
            href: '/admin/reports/bookings',
            icon: CalendarCheck,
            show: true,
        },
        {
            label: t('admin.reports.workers'),
            href: '/admin/reports/workers',
            icon: Users,
            show: true,
        },
        {
            label: t('admin.reports.finance'),
            href: '/admin/reports/finance',
            icon: Banknote,
            show: canViewFinance,
        },
        {
            label: t('admin.reports.complaints'),
            href: '/admin/reports/complaints',
            icon: Flag,
            show: true,
        },
    ].filter((r) => r.show);

    return (
        <AdminLayout>
            <Head title={`${t('admin.reports.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.reports.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.reports.subtitle')}</p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    {reports.map((report) => {
                        const Icon = report.icon;
                        return (
                            <Link key={report.href} href={report.href} className="block transition-transform hover:-translate-y-0.5">
                                <Card>
                                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                                        <CardTitle className="text-base font-semibold text-[#142B45]">{report.label}</CardTitle>
                                        <Icon className="h-5 w-5 text-[#16A6A1]" aria-hidden="true" />
                                    </CardHeader>
                                    <CardContent>
                                        <p className="text-xs text-[#64748B]">{t('admin.reports.export_note')}</p>
                                    </CardContent>
                                </Card>
                            </Link>
                        );
                    })}
                </div>
            </div>
        </AdminLayout>
    );
}
