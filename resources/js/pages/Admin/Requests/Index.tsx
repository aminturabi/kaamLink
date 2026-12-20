import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

interface AdminRequestRow {
    id: number;
    request_number: string;
    title: string;
    status: string;
    customer_name: string | null;
    occupation_name: string | null;
    location_name: string | null;
    preferred_worker: string | null;
    preferred_date: string | null;
    created_at: string | null;
}

interface Props {
    requests: Paginated<AdminRequestRow>;
    filters: { search: string; status: string };
    statuses: string[];
}

export default function AdminRequestsIndex({ requests, filters, statuses }: Props) {
    const { t, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/requests', { search: search || undefined, status: status || undefined }, { preserveState: true, replace: true });
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.requests.title')} — ${brand.name}`} />

            <div className="space-y-6 p-6">
                <h1 className="text-2xl font-bold">{t('admin.requests.title')}</h1>

                <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={t('requests.title')}
                        className="w-64"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                        aria-label={t('requests.status')}
                    >
                        <option value="">—</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>
                                {t(`requests.${s}`, s)}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline" size="sm">
                        {t('common.view')}
                    </Button>
                </form>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('admin.requests.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {requests.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('requests.empty')}</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-start text-xs text-[#64748B]">
                                            <th className="py-2 pe-3 text-start">{t('requests.title_label')}</th>
                                            <th className="py-2 pe-3 text-start">{t('requests.customer')}</th>
                                            <th className="py-2 pe-3 text-start">{t('requests.occupation')}</th>
                                            <th className="py-2 pe-3 text-start">{t('requests.status')}</th>
                                            <th className="py-2 text-start" />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {requests.data.map((r) => (
                                            <tr key={r.id} className="border-b border-[#64748B]/10">
                                                <td className="py-3 pe-3">
                                                    <p className="font-semibold">{r.title}</p>
                                                    <p className="text-xs text-[#64748B]">{r.request_number}</p>
                                                </td>
                                                <td className="py-3 pe-3">{r.customer_name ?? '—'}</td>
                                                <td className="py-3 pe-3">{r.occupation_name ?? '—'}</td>
                                                <td className="py-3 pe-3">
                                                    <StatusBadge status={r.status} kind="request" />
                                                </td>
                                                <td className="py-3 text-end">
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={`/admin/requests/${r.id}`}>{t('common.view')}</Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <Pagination links={requests.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
