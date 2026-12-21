import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

interface ComplaintRow {
    id: number;
    booking_number: string | null;
    filed_by_name: string | null;
    category: string;
    status: string;
    created_at: string | null;
    resolved_at: string | null;
}

export default function ComplaintsReport({
    rows,
    filters,
    statuses,
    categories,
}: {
    rows: Paginated<ComplaintRow>;
    filters: { from: string | null; to: string | null; status: string; category: string };
    statuses: string[];
    categories: string[];
}) {
    const { t, brand } = useTranslation();
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [status, setStatus] = useState(filters.status);
    const [category, setCategory] = useState(filters.category);

    const queryParams = () => {
        const params = new URLSearchParams();
        if (from) params.set('from', from);
        if (to) params.set('to', to);
        if (status) params.set('status', status);
        if (category) params.set('category', category);
        return params;
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/reports/complaints', Object.fromEntries(queryParams()), { preserveState: true, replace: true });
    };

    const exportHref = `/admin/reports/complaints/export?${queryParams().toString()}`;

    return (
        <AdminLayout>
            <Head title={`${t('admin.reports.complaints')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.reports.complaints')}</h1>
                        <p className="mt-1 text-sm text-[#64748B]">
                            {rows.total} {t('admin.reports.rows')}
                        </p>
                    </div>
                    <Button asChild>
                        <a href={exportHref}>{t('admin.reports.export_csv')}</a>
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} aria-label={t('admin.reports.from')} />
                            <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} aria-label={t('admin.reports.to')} />
                            <select
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                {statuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                {categories.map((c) => (
                                    <option key={c} value={c}>
                                        {c}
                                    </option>
                                ))}
                            </select>
                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1">
                                    {t('admin.common.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setFrom('');
                                        setTo('');
                                        setStatus('');
                                        setCategory('');
                                        router.get('/admin/reports/complaints');
                                    }}
                                >
                                    {t('admin.common.reset')}
                                </Button>
                            </div>
                        </form>
                        <p className="mt-3 text-xs text-[#64748B]">{t('admin.reports.export_note')}</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="overflow-x-auto pt-6">
                        {rows.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">ID</th>
                                        <th className="pb-3 text-start">Booking</th>
                                        <th className="pb-3 text-start">Filed By</th>
                                        <th className="pb-3 text-start">Category</th>
                                        <th className="pb-3 text-start">Status</th>
                                        <th className="pb-3 text-start">Created</th>
                                        <th className="pb-3 text-start">Resolved</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {rows.data.map((row) => (
                                        <tr key={row.id} className="align-top hover:bg-[#EAF3F8]/40">
                                            <td className="py-3 font-medium text-[#142B45]">#{row.id}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.booking_number ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.filed_by_name ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.category}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.status}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.created_at ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.resolved_at ?? '-'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={rows.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
