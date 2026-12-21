import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { ComplaintItem, Paginated } from '@/types';

interface Props {
    complaints: Paginated<ComplaintItem>;
    status: string;
    statuses: string[];
}

export default function AdminComplaintsIndex({ complaints, status, statuses }: Props) {
    const { t, brand } = useTranslation();
    const [filter, setFilter] = useState(status);

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/complaints', { status: filter || undefined }, { preserveState: true, replace: true });
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.complaints.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('admin.complaints.title')}</h1>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilter} className="flex flex-wrap items-end gap-3">
                            <div className="space-y-2">
                                <select
                                    value={filter}
                                    onChange={(e) => setFilter(e.target.value)}
                                    className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    aria-label={t('complaints.status')}
                                >
                                    <option value="">{t('admin.common.all')}</option>
                                    {statuses.map((value) => (
                                        <option key={value} value={value}>
                                            {t(`complaints.${value}`, value)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button type="submit">{t('admin.common.filter')}</Button>
                        </form>
                    </CardContent>
                </Card>

                {complaints.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-[#64748B]">{t('admin.complaints.empty')}</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.complaints.title')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-3 text-sm">
                                {complaints.data.map((complaint) => (
                                    <li key={complaint.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-3">
                                        <Link href={`/admin/complaints/${complaint.id}`} className="text-[#16A6A1] hover:underline">
                                            {complaint.booking_number} · {t(`complaints.categories.${complaint.category}`, complaint.category)} ·{' '}
                                            {t(`complaints.${complaint.status}`, complaint.status)}
                                        </Link>
                                        <span className="text-xs text-[#64748B]">{complaint.created_at}</span>
                                    </li>
                                ))}
                            </ul>
                            <Pagination links={complaints.links} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </AdminLayout>
    );
}
