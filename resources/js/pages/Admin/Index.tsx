import { Head, Link } from '@inertiajs/react';
import { Briefcase, FolderKanban, MapPin, Users } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';

interface AdminStats {
    locations_total: number;
    locations_active: number;
    categories_total: number;
    occupations_total: number;
    workers_total: number;
    workers_published: number;
}

interface RecentLog {
    id: number;
    action: string;
    entity_type: string;
    entity_id: number | null;
    actor_name: string | null;
    created_at: string | null;
}

export default function AdminIndex({
    stats,
    recentLogs,
}: {
    stats: AdminStats;
    recentLogs: RecentLog[];
}) {
    const { t, brand } = useTranslation();

    const cards = [
        {
            label: t('admin.stats.locations'),
            value: stats.locations_total,
            sub: `${stats.locations_active} ${t('admin.stats.active_locations')}`,
            icon: MapPin,
            href: '/admin/locations',
        },
        {
            label: t('admin.stats.categories'),
            value: stats.categories_total,
            sub: t('admin.nav.categories'),
            icon: FolderKanban,
            href: '/admin/occupation-categories',
        },
        {
            label: t('admin.stats.occupations'),
            value: stats.occupations_total,
            sub: t('admin.nav.occupations'),
            icon: Briefcase,
            href: '/admin/occupations',
        },
        {
            label: t('admin.stats.workers'),
            value: stats.workers_total,
            sub: `${stats.workers_published} ${t('admin.stats.published_workers')}`,
            icon: Users,
            href: '/admin/workers',
        },
    ];

    return (
        <AdminLayout>
            <Head title={`${t('admin.overview.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.overview.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.overview.subtitle')}</p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => {
                        const Icon = card.icon;
                        return (
                            <Link key={card.label} href={card.href} className="block transition-transform hover:-translate-y-0.5">
                                <Card>
                                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                                        <CardTitle className="text-sm font-medium text-[#64748B]">
                                            {card.label}
                                        </CardTitle>
                                        <Icon className="h-4 w-4 text-[#16A6A1]" aria-hidden="true" />
                                    </CardHeader>
                                    <CardContent>
                                        <div className="text-2xl font-bold text-[#142B45]">{card.value}</div>
                                        <p className="mt-1 text-xs text-[#64748B]">{card.sub}</p>
                                    </CardContent>
                                </Card>
                            </Link>
                        );
                    })}
                </div>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>{t('admin.recent_activity')}</CardTitle>
                        <Link href="/admin/audit-logs" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                            {t('admin.nav.audit_logs')}
                        </Link>
                    </CardHeader>
                    <CardContent>
                        {recentLogs.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <div className="divide-y divide-[#64748B]/15">
                                {recentLogs.map((log) => (
                                    <div key={log.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                                        <div>
                                            <span className="font-semibold text-[#142B45]">{log.action}</span>{' '}
                                            <span className="text-xs text-[#64748B]">
                                                ({log.entity_type} #{log.entity_id ?? '-'})
                                            </span>
                                        </div>
                                        <div className="text-xs text-[#64748B]">
                                            {log.actor_name ?? t('admin.audit.system')} •{' '}
                                            {log.created_at ? new Date(log.created_at).toLocaleString() : '-'}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
