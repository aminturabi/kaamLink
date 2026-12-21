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

interface FinanceRow {
    id: number;
    booking_number: string | null;
    worker_name: string | null;
    entry_type: string;
    gross_amount: string;
    commission_amount: string;
    worker_amount: string;
    settled_amount: string;
    outstanding_amount: number;
    created_at: string | null;
}

interface FinanceTotals {
    gross_amount: number;
    commission_amount: number;
    commission_owed: number;
    commission_collected: number;
    entries_count: number;
}

export default function FinanceReport({
    rows,
    filters,
    totals,
    entryTypes,
}: {
    rows: Paginated<FinanceRow>;
    filters: { from: string | null; to: string | null; entry_type: string; outstanding_only: boolean };
    totals: FinanceTotals;
    entryTypes: string[];
}) {
    const { t, brand } = useTranslation();
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [entryType, setEntryType] = useState(filters.entry_type);
    const [outstandingOnly, setOutstandingOnly] = useState(filters.outstanding_only);

    const queryParams = () => {
        const params = new URLSearchParams();
        if (from) params.set('from', from);
        if (to) params.set('to', to);
        if (entryType) params.set('entry_type', entryType);
        if (outstandingOnly) params.set('outstanding_only', '1');
        return params;
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/reports/finance', Object.fromEntries(queryParams()), { preserveState: true, replace: true });
    };

    const exportHref = `/admin/reports/finance/export?${queryParams().toString()}`;

    return (
        <AdminLayout>
            <Head title={`${t('admin.reports.finance')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.reports.finance')}</h1>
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
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">{t('admin.reports.total_gross')}</p>
                                <p className="mt-1 text-xl font-bold text-[#142B45]">{totals.gross_amount}</p>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">{t('admin.reports.total_commission')}</p>
                                <p className="mt-1 text-xl font-bold text-[#142B45]">{totals.commission_amount}</p>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">{t('admin.reports.commission_owed')}</p>
                                <p className="mt-1 text-xl font-bold text-[#142B45]">{totals.commission_owed}</p>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">{t('admin.reports.commission_collected')}</p>
                                <p className="mt-1 text-xl font-bold text-[#142B45]">{totals.commission_collected}</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} aria-label={t('admin.reports.from')} />
                            <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} aria-label={t('admin.reports.to')} />
                            <select
                                value={entryType}
                                onChange={(e) => setEntryType(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                {entryTypes.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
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
                                        setEntryType('');
                                        setOutstandingOnly(false);
                                        router.get('/admin/reports/finance');
                                    }}
                                >
                                    {t('admin.common.reset')}
                                </Button>
                            </div>
                        </form>
                        <label className="mt-3 flex cursor-pointer items-center gap-2 text-sm text-[#142B45]">
                            <input
                                type="checkbox"
                                checked={outstandingOnly}
                                onChange={(e) => setOutstandingOnly(e.target.checked)}
                                className="h-4 w-4"
                            />
                            {t('admin.dashboard.commission_owed')}
                        </label>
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
                                        <th className="pb-3 text-start">Booking</th>
                                        <th className="pb-3 text-start">Worker</th>
                                        <th className="pb-3 text-start">Type</th>
                                        <th className="pb-3 text-start">Gross (PKR)</th>
                                        <th className="pb-3 text-start">Commission (PKR)</th>
                                        <th className="pb-3 text-start">Worker (PKR)</th>
                                        <th className="pb-3 text-start">Settled (PKR)</th>
                                        <th className="pb-3 text-start">Outstanding (PKR)</th>
                                        <th className="pb-3 text-start">Created</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {rows.data.map((row) => (
                                        <tr key={row.id} className="align-top hover:bg-[#EAF3F8]/40">
                                            <td className="py-3 font-medium text-[#142B45]">{row.booking_number ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.worker_name ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.entry_type}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.gross_amount}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.commission_amount}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.worker_amount}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.settled_amount}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.outstanding_amount}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.created_at ?? '-'}</td>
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
