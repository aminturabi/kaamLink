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

interface AdminBookingRow {
    id: number;
    booking_number: string;
    status: string;
    customer_name: string | null;
    worker_name: string | null;
    occupation_name: string | null;
    location_name: string | null;
    scheduled_at: string | null;
    created_at: string | null;
}

interface Props {
    bookings: Paginated<AdminBookingRow>;
    filters: { search: string; status: string };
    statuses: string[];
}

export default function AdminBookingsIndex({ bookings, filters, statuses }: Props) {
    const { t, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/bookings', { search: search || undefined, status: status || undefined }, { preserveState: true, replace: true });
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.bookings.title')} — ${brand.name}`} />

            <div className="space-y-6 p-6">
                <h1 className="text-2xl font-bold">{t('admin.bookings.title')}</h1>

                <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={t('bookings.title')}
                        className="w-64"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                        aria-label={t('bookings.status')}
                    >
                        <option value="">—</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>
                                {t(`bookings.${s}`, s)}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline" size="sm">
                        {t('common.view')}
                    </Button>
                </form>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('admin.bookings.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {bookings.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('bookings.empty')}</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-start text-xs text-[#64748B]">
                                            <th className="py-2 pe-3 text-start">{t('bookings.title')}</th>
                                            <th className="py-2 pe-3 text-start">{t('requests.customer')}</th>
                                            <th className="py-2 pe-3 text-start">{t('requests.worker')}</th>
                                            <th className="py-2 pe-3 text-start">{t('bookings.status')}</th>
                                            <th className="py-2 text-start" />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {bookings.data.map((b) => (
                                            <tr key={b.id} className="border-b border-[#64748B]/10">
                                                <td className="py-3 pe-3">
                                                    <p className="font-semibold">{b.booking_number}</p>
                                                    <p className="text-xs text-[#64748B]">{b.occupation_name ?? '—'}</p>
                                                </td>
                                                <td className="py-3 pe-3">{b.customer_name ?? '—'}</td>
                                                <td className="py-3 pe-3">{b.worker_name ?? '—'}</td>
                                                <td className="py-3 pe-3">
                                                    <StatusBadge status={b.status} kind="booking" />
                                                </td>
                                                <td className="py-3 text-end">
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={`/admin/bookings/${b.id}`}>{t('common.view')}</Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <Pagination links={bookings.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
