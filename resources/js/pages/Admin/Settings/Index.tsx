import { Head, Link } from '@inertiajs/react';
import { Banknote, FolderKanban, MapPin } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';

export default function SettingsIndex({
    commission,
    catalogue,
}: {
    commission: {
        rules_count: number;
        active_rule: { name: string; scope: string; percentage: string } | null;
    };
    catalogue: { locations_total: number; locations_active: number; categories_total: number };
}) {
    const { t, brand } = useTranslation();

    return (
        <AdminLayout>
            <Head title={`${t('admin.settings.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.settings.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.settings.subtitle')}</p>
                </div>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="flex items-center gap-2">
                            <Banknote className="h-4 w-4 text-[#16A6A1]" aria-hidden="true" />
                            {t('admin.settings.commission_rules')}
                        </CardTitle>
                        <Link href="/admin/finance" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                            {t('admin.settings.manage')}
                        </Link>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm text-[#64748B]">{t('admin.settings.commission_note')}</p>
                        {commission.active_rule ? (
                            <p className="mt-3 text-sm font-medium text-[#142B45]">
                                {commission.active_rule.name} · {commission.active_rule.scope} ·{' '}
                                {commission.active_rule.percentage}%
                            </p>
                        ) : (
                            <p className="mt-3 text-sm font-medium text-[#142B45]">{t('admin.settings.no_active_rule')}</p>
                        )}
                        <p className="mt-1 text-xs text-[#64748B]">
                            {commission.rules_count} {t('admin.settings.commission_rules')}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="flex items-center gap-2">
                            <FolderKanban className="h-4 w-4 text-[#16A6A1]" aria-hidden="true" />
                            {t('admin.settings.catalogue')}
                        </CardTitle>
                        <Link href="/admin/occupation-categories" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                            {t('admin.settings.manage')}
                        </Link>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm text-[#64748B]">
                            {catalogue.locations_total} {t('admin.nav.locations')} ({catalogue.locations_active}{' '}
                            {t('admin.stats.active_locations')}) · {catalogue.categories_total} {t('admin.nav.categories')}
                        </p>
                        <p className="mt-3 text-xs text-[#64748B]">
                            <Link href="/admin/locations" className="font-semibold text-[#16A6A1] hover:underline">
                                <MapPin className="me-1 inline h-3 w-3" aria-hidden="true" />
                                {t('admin.nav.locations')}
                            </Link>
                        </p>
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
