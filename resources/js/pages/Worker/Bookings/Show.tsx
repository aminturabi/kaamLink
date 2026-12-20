import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { BookingHistoryItem, BookingItem } from '@/types';

interface Props {
    booking: BookingItem;
    history: BookingHistoryItem[];
}

export default function WorkerBookingsShow({ booking, history }: Props) {
    const { t, brand } = useTranslation();
    const [reason, setReason] = useState('');
    const [disputeReason, setDisputeReason] = useState('');

    const patch = (action: string, data: { reason?: string; note?: string } = {}) => {
        router.patch(`/worker/bookings/${booking.id}/${action}`, data);
    };

    const cancel = (e: FormEvent) => {
        e.preventDefault();
        patch('cancel', { reason: reason || undefined });
    };

    const dispute = (e: FormEvent) => {
        e.preventDefault();
        patch('dispute', { reason: disputeReason });
    };

    const canCancel = ['pending', 'accepted', 'confirmed', 'in_progress'].includes(booking.status);

    return (
        <AppLayout>
            <Head title={`${booking.booking_number} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">{booking.service_request?.title ?? booking.booking_number}</h1>
                    <StatusBadge status={booking.status} kind="booking" />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('bookings.details')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <p>
                            <span className="font-semibold">{booking.booking_number}</span>
                        </p>
                        <p>
                            {booking.occupation?.name} · {booking.location?.name}
                        </p>
                        {booking.scheduled_at && (
                            <p>
                                {t('bookings.scheduled_at')}: {booking.scheduled_at}
                            </p>
                        )}
                        {booking.customer && (
                            <p>
                                {t('requests.customer')}: {booking.customer.name}
                                {booking.customer.phone ? ` · ${booking.customer.phone}` : ''}
                            </p>
                        )}
                        {booking.service_request?.description && <p>{booking.service_request.description}</p>}
                        {booking.service_request?.address_summary && (
                            <p>
                                {t('requests.address')}: {booking.service_request.address_summary}
                            </p>
                        )}
                        {booking.customer_notes && (
                            <p>
                                {t('bookings.customer_notes')}: {booking.customer_notes}
                            </p>
                        )}
                        {booking.cancellation_reason && (
                            <p>
                                {t('bookings.cancel_reason')}: {booking.cancellation_reason}
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('messages.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Button asChild variant="outline">
                            <Link href={`/bookings/${booking.id}/conversation`}>{t('messages.conversation')}</Link>
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('bookings.history')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {history.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('bookings.no_history')}</p>
                        ) : (
                            <ul className="space-y-2 text-sm">
                                {history.map((h) => (
                                    <li key={h.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <span>
                                            {h.from_status ? `${h.from_status} → ` : ''}
                                            <strong>{h.to_status}</strong>
                                            {h.note ? ` — ${h.note}` : ''}
                                            {h.changed_by ? ` (${h.changed_by})` : ''}
                                        </span>
                                        <span className="text-xs text-[#64748B]">{h.created_at}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('bookings.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {booking.status === 'pending' && (
                            <>
                                <Button type="button" onClick={() => patch('accept')}>
                                    {t('bookings.accept')}
                                </Button>
                                <Button type="button" variant="outline" onClick={() => patch('decline')}>
                                    {t('bookings.decline')}
                                </Button>
                            </>
                        )}
                        {booking.status === 'confirmed' && (
                            <Button type="button" onClick={() => patch('start')}>
                                {t('bookings.start')}
                            </Button>
                        )}
                        {booking.status === 'in_progress' && (
                            <Button type="button" onClick={() => patch('complete')}>
                                {t('bookings.complete')}
                            </Button>
                        )}
                    </CardContent>
                </Card>

                {['in_progress', 'completed'].includes(booking.status) && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('bookings.dispute')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={dispute} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="dispute-reason">{t('bookings.dispute_reason')}</Label>
                                    <Textarea
                                        id="dispute-reason"
                                        value={disputeReason}
                                        onChange={(e) => setDisputeReason(e.target.value)}
                                        required
                                        rows={3}
                                    />
                                </div>
                                <Button type="submit" variant="outline">
                                    {t('bookings.dispute')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {canCancel && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('bookings.cancel')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={cancel} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="cancel-reason">{t('bookings.cancel_reason')}</Label>
                                    <Input
                                        id="cancel-reason"
                                        value={reason}
                                        onChange={(e) => setReason(e.target.value)}
                                        maxLength={500}
                                    />
                                </div>
                                <Button type="submit" variant="outline">
                                    {t('bookings.cancel')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/worker/bookings">{t('common.back')}</Link>
                </Button>
            </div>
        </AppLayout>
    );
}
