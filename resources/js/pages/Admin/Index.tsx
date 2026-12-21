import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Briefcase, FolderKanban, MapPin, Star, Users } from 'lucide-react';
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

interface UsersByRole {
    super_admin: number;
    admin_staff: number;
    customer: number;
    worker: number;
    suspended: number;
}

interface WorkersSummary {
    pending_verification: number;
    approved: number;
    published: number;
    suspended: number;
}

interface ComplaintItem {
    id: number;
    booking_number: string | null;
    filed_by_name: string | null;
    category: string;
    status: string;
    created_at: string | null;
}

interface ReviewItem {
    id: number;
    rating: number;
    comment: string | null;
    worker_name: string | null;
    customer_name: string | null;
    is_hidden: boolean;
    created_at: string | null;
}

interface FinanceSummary {
    gross_amount: number;
    commission_amount: number;
    worker_amount: number;
    commission_owed: number;
    commission_collected: number;
    entries_count: number;
    completed_bookings_with_commission: number;
    pending_settlements: number;
    pending_settlements_amount: number;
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
    usersByRole,
    workers,
    requestsByStatus,
    bookingsByStatus,
    complaints,
    actionNeeded,
    recentReviews,
    finance,
    recentLogs,
}: {
    stats: AdminStats;
    usersByRole: UsersByRole | null;
    workers: WorkersSummary;
    requestsByStatus: Record<string, number>;
    bookingsByStatus: Record<string, number>;
    complaints: { open: number; under_review: number; recent_open: ComplaintItem[] };
    actionNeeded: {
        workers_pending_verification: number;
        complaints_open: number;
        bookings_disputed: number;
        requests_open: number;
        settlements_pending: number;
    };
    recentReviews: ReviewItem[];
    finance: FinanceSummary | null;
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

    const attentionItems = [
        {
            label: t('admin.dashboard.workers_pending'),
            value: actionNeeded.workers_pending_verification,
            href: '/admin/workers?verification_status=pending_review',
        },
        {
            label: t('admin.dashboard.open_complaints'),
            value: actionNeeded.complaints_open,
            href: '/admin/complaints?status=open',
        },
        {
            label: t('admin.nav.bookings'),
            value: actionNeeded.bookings_disputed,
            href: '/admin/bookings?status=disputed',
        },
        {
            label: t('admin.nav.requests'),
            value: actionNeeded.requests_open,
            href: '/admin/requests?status=open',
        },
        {
            label: t('admin.dashboard.pending_settlements'),
            value: actionNeeded.settlements_pending,
            href: '/admin/settlements',
        },
    ];
    const attentionTotal = attentionItems.reduce((sum, item) => sum + item.value, 0);

    const statusRows = (byStatus: Record<string, number>, baseHref: string) =>
        Object.entries(byStatus)
            .sort((a, b) => b[1] - a[1])
            .map(([status, total]) => (
                <Link
                    key={status}
                    href={`${baseHref}?status=${status}`}
                    className="flex items-center justify-between py-2 text-sm hover:underline"
                >
                    <span className="font-medium text-[#142B45]">{status}</span>
                    <span className="font-bold text-[#142B45]">{total}</span>
                </Link>
            ));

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
                        <CardTitle className="flex items-center gap-2">
                            <AlertTriangle className="h-4 w-4 text-[#16A6A1]" aria-hidden="true" />
                            {t('admin.dashboard.action_needed')}
                        </CardTitle>
                        <Link href="/admin/reports" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                            {t('admin.nav.reports')}
                        </Link>
                    </CardHeader>
                    <CardContent>
                        {attentionTotal === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('admin.dashboard.no_action_needed')}</p>
                        ) : (
                            <div className="divide-y divide-[#64748B]/15">
                                {attentionItems
                                    .filter((item) => item.value > 0)
                                    .map((item) => (
                                        <Link
                                            key={item.label}
                                            href={item.href}
                                            className="flex items-center justify-between py-2.5 text-sm hover:underline"
                                        >
                                            <span className="font-medium text-[#142B45]">{item.label}</span>
                                            <span className="rounded-full bg-[#16A6A1]/10 px-2.5 py-0.5 text-xs font-bold text-[#142B45]">
                                                {item.value}
                                            </span>
                                        </Link>
                                    ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <div className="grid gap-4 lg:grid-cols-2">
                    {usersByRole !== null && (
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle>{t('admin.dashboard.users_by_role')}</CardTitle>
                                <Link href="/admin/users" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                    {t('admin.dashboard.view_all')}
                                </Link>
                            </CardHeader>
                            <CardContent>
                                <div className="divide-y divide-[#64748B]/15">
                                    {(
                                        [
                                            ['super_admin', usersByRole.super_admin],
                                            ['admin_staff', usersByRole.admin_staff],
                                            ['customer', usersByRole.customer],
                                            ['worker', usersByRole.worker],
                                        ] as const
                                    ).map(([role, total]) => (
                                        <Link
                                            key={role}
                                            href={`/admin/users?role=${role}`}
                                            className="flex items-center justify-between py-2 text-sm hover:underline"
                                        >
                                            <span className="font-medium text-[#142B45]">{role}</span>
                                            <span className="font-bold text-[#142B45]">{total}</span>
                                        </Link>
                                    ))}
                                    <Link
                                        href="/admin/users?status=suspended"
                                        className="flex items-center justify-between py-2 text-sm hover:underline"
                                    >
                                        <span className="font-medium text-[#142B45]">{t('admin.users.suspended')}</span>
                                        <span className="font-bold text-[#142B45]">{usersByRole.suspended}</span>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('admin.stats.workers')}</CardTitle>
                            <Link href="/admin/workers" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            <div className="divide-y divide-[#64748B]/15">
                                <Link
                                    href="/admin/workers?verification_status=pending_review"
                                    className="flex items-center justify-between py-2 text-sm hover:underline"
                                >
                                    <span className="font-medium text-[#142B45]">{t('admin.dashboard.workers_pending')}</span>
                                    <span className="font-bold text-[#142B45]">{workers.pending_verification}</span>
                                </Link>
                                <Link
                                    href="/admin/workers?verification_status=approved"
                                    className="flex items-center justify-between py-2 text-sm hover:underline"
                                >
                                    <span className="font-medium text-[#142B45]">{t('admin.dashboard.workers_approved')}</span>
                                    <span className="font-bold text-[#142B45]">{workers.approved}</span>
                                </Link>
                                <Link
                                    href="/admin/workers?publication_status=published"
                                    className="flex items-center justify-between py-2 text-sm hover:underline"
                                >
                                    <span className="font-medium text-[#142B45]">{t('admin.stats.published_workers')}</span>
                                    <span className="font-bold text-[#142B45]">{workers.published}</span>
                                </Link>
                                <Link
                                    href="/admin/workers?verification_status=suspended"
                                    className="flex items-center justify-between py-2 text-sm hover:underline"
                                >
                                    <span className="font-medium text-[#142B45]">{t('admin.users.suspended')}</span>
                                    <span className="font-bold text-[#142B45]">{workers.suspended}</span>
                                </Link>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('admin.dashboard.requests_by_status')}</CardTitle>
                            <Link href="/admin/requests" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            {Object.keys(requestsByStatus).length === 0 ? (
                                <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                            ) : (
                                <div className="divide-y divide-[#64748B]/15">{statusRows(requestsByStatus, '/admin/requests')}</div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('admin.dashboard.bookings_by_status')}</CardTitle>
                            <Link href="/admin/bookings" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            {Object.keys(bookingsByStatus).length === 0 ? (
                                <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                            ) : (
                                <div className="divide-y divide-[#64748B]/15">{statusRows(bookingsByStatus, '/admin/bookings')}</div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {finance !== null && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('admin.dashboard.finance_summary')}</CardTitle>
                            <Link href="/admin/finance" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">{t('admin.dashboard.total_gross')}</p>
                                    <p className="mt-1 text-xl font-bold text-[#142B45]">{finance.gross_amount}</p>
                                </div>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">{t('admin.dashboard.total_commission')}</p>
                                    <p className="mt-1 text-xl font-bold text-[#142B45]">{finance.commission_amount}</p>
                                </div>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">{t('admin.dashboard.commission_owed')}</p>
                                    <p className="mt-1 text-xl font-bold text-[#142B45]">{finance.commission_owed}</p>
                                </div>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">{t('admin.dashboard.commission_collected')}</p>
                                    <p className="mt-1 text-xl font-bold text-[#142B45]">{finance.commission_collected}</p>
                                </div>
                            </div>
                            <p className="mt-4 text-xs text-[#64748B]">
                                <Link href="/admin/settlements" className="font-semibold text-[#16A6A1] hover:underline">
                                    {finance.pending_settlements} {t('admin.dashboard.pending_settlements')}
                                </Link>
                                {' — '}
                                {finance.pending_settlements_amount} PKR
                                {' · '}
                                <Link href="/admin/reports/finance" className="font-semibold text-[#16A6A1] hover:underline">
                                    {t('admin.reports.finance')}
                                </Link>
                            </p>
                        </CardContent>
                    </Card>
                )}

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('admin.dashboard.open_complaints')}</CardTitle>
                            <Link href="/admin/complaints" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            {complaints.recent_open.length === 0 ? (
                                <p className="text-sm text-[#64748B]">{t('admin.dashboard.no_open_complaints')}</p>
                            ) : (
                                <div className="divide-y divide-[#64748B]/15">
                                    {complaints.recent_open.map((complaint) => (
                                        <Link
                                            key={complaint.id}
                                            href={`/admin/complaints/${complaint.id}`}
                                            className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm hover:underline"
                                        >
                                            <span className="font-medium text-[#142B45]">
                                                #{complaint.id} · {complaint.category}
                                                {complaint.booking_number ? ` · ${complaint.booking_number}` : ''}
                                            </span>
                                            <span className="text-xs text-[#64748B]">
                                                {complaint.filed_by_name ?? '-'} · {complaint.status}
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="flex items-center gap-2">
                                <Star className="h-4 w-4 text-[#16A6A1]" aria-hidden="true" />
                                {t('admin.dashboard.recent_reviews')}
                            </CardTitle>
                            <Link href="/admin/reviews" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                                {t('admin.dashboard.view_all')}
                            </Link>
                        </CardHeader>
                        <CardContent>
                            {recentReviews.length === 0 ? (
                                <p className="text-sm text-[#64748B]">{t('admin.dashboard.no_reviews')}</p>
                            ) : (
                                <div className="divide-y divide-[#64748B]/15">
                                    {recentReviews.map((review) => (
                                        <div key={review.id} className="py-2.5 text-sm">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-semibold text-[#142B45]">
                                                    {'★'.repeat(review.rating)}
                                                    {'☆'.repeat(Math.max(0, 5 - review.rating))}
                                                </span>
                                                <span className="text-xs text-[#64748B]">
                                                    {review.worker_name ?? '-'}
                                                    {review.is_hidden ? ' · hidden' : ''}
                                                </span>
                                            </div>
                                            {review.comment && (
                                                <p className="mt-1 text-xs text-[#64748B]">{review.comment}</p>
                                            )}
                                            <p className="mt-1 text-xs text-[#64748B]">{review.customer_name ?? '-'}</p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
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
