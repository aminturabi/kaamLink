import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { BookingItem, Paginated } from '@/types';

interface BookingsIndexProps {
    bookings: Paginated<BookingItem>;
    statusFilter: string;
    statuses: string[];
}

export default function BookingsIndex({ bookings, statusFilter, statuses }: BookingsIndexProps) {
    const { t, brand } = useTranslation();
    const [status, setStatus] = useState(statusFilter);

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get('/bookings', { status: status || undefined }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout>
            <Head title={`${t('bookings.my_bookings')} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('bookings.my_bookings')}</h1>

                <form onSubmit={applyFilter} className="flex flex-wrap items-center gap-2">
                    <label htmlFor="status-filter" className="text-sm font-medium">
                        {t('bookings.status')}
                    </label>
                    <select
                        id="status-filter"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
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
                        <CardTitle>{t('bookings.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {bookings.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('bookings.empty')}</p>
                        ) : (
                            <ul className="divide-y divide-[#64748B]/15">
                                {bookings.data.map((b) => (
                                    <li key={b.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <p className="font-semibold">{b.service_request?.title ?? b.booking_number}</p>
                                            <p className="text-xs text-[#64748B]">
                                                {b.booking_number} · {b.occupation?.name} · {b.worker?.display_name ?? '—'}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <StatusBadge status={b.status} kind="booking" />
                                            <Button asChild variant="outline" size="sm">
                                                <Link href={`/bookings/${b.id}`}>{t('common.view')}</Link>
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Pagination links={bookings.links} />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
