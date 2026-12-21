import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated, SettlementListItem } from '@/types';

interface Props {
    settlements: Paginated<SettlementListItem>;
    status: string;
    statuses: string[];
    workerId: number;
    workers: { id: number; display_name: string }[];
}

function money(value: string | number): string {
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

export default function AdminSettlementsIndex({ settlements, status, statuses, workerId, workers }: Props) {
    const { t, brand } = useTranslation();
    const [statusFilter, setStatusFilter] = useState(status);
    const [workerFilter, setWorkerFilter] = useState(workerId > 0 ? String(workerId) : '');
    const [newWorker, setNewWorker] = useState('');

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/settlements',
            { status: statusFilter || undefined, worker_id: workerFilter ? Number(workerFilter) : undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${t('settlements.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('settlements.title')}</h1>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilter} className="flex flex-wrap items-end gap-3">
                            <div className="space-y-2">
                                <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm" aria-label={t('settlements.status')}>
                                    <option value="">{t('admin.common.all')}</option>
                                    {statuses.map((value) => (
                                        <option key={value} value={value}>
                                            {t(`settlements.${value}`, value)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="space-y-2">
                                <select value={workerFilter} onChange={(e) => setWorkerFilter(e.target.value)} className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm" aria-label={t('settlements.worker')}>
                                    <option value="">{t('admin.common.all')}</option>
                                    {workers.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.display_name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button type="submit">{t('admin.common.filter')}</Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('settlements.create')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-3">
                        <select value={newWorker} onChange={(e) => setNewWorker(e.target.value)} className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm" aria-label={t('settlements.worker')}>
                            <option value="">{t('settlements.worker')}</option>
                            {workers.map((w) => (
                                <option key={w.id} value={w.id}>
                                    {w.display_name}
                                </option>
                            ))}
                        </select>
                        <Button asChild disabled={!newWorker}>
                            <Link href={newWorker ? `/admin/settlements/create/${newWorker}` : '#'}>{t('settlements.create')}</Link>
                        </Button>
                    </CardContent>
                </Card>

                {settlements.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-[#64748B]">{t('settlements.empty')}</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <ul className="space-y-3">
                                {settlements.data.map((s) => (
                                    <li key={s.id} className="flex flex-wrap items-center justify-between gap-2 border-b border-[#64748B]/10 pb-3 last:border-0">
                                        <div>
                                            <Link href={`/admin/settlements/${s.id}`} className="font-medium text-[#16A6A1] hover:underline">
                                                {s.settlement_number}
                                            </Link>
                                            <p className="text-xs text-[#64748B]">
                                                {s.worker_name} · {t(`settlements.${s.status}`, s.status)}
                                            </p>
                                        </div>
                                        <p className="text-sm">
                                            {money(s.paid_amount)} / {money(s.total_amount)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                            <Pagination links={settlements.links} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </AdminLayout>
    );
}
