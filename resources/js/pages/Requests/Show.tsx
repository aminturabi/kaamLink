import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { BookingItem, RequestAttachmentItem, ServiceRequestItem } from '@/types';

interface ShowProps {
    serviceRequest: ServiceRequestItem;
    attachments: RequestAttachmentItem[];
    bookings: BookingItem[];
}

export default function RequestsShow({ serviceRequest, attachments, bookings }: ShowProps) {
    const { t, brand } = useTranslation();
    const [reason, setReason] = useState('');

    const cancel = (e: FormEvent) => {
        e.preventDefault();
        router.patch(`/requests/${serviceRequest.id}/cancel`, { reason: reason || undefined });
    };

    const canCancel = serviceRequest.status === 'open' || serviceRequest.status === 'assigned';

    return (
        <AppLayout>
            <Head title={`${serviceRequest.title} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">{serviceRequest.title}</h1>
                    <StatusBadge status={serviceRequest.status} kind="request" />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('requests.details')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <p>
                            <span className="font-semibold">{serviceRequest.request_number}</span>
                        </p>
                        <p>{serviceRequest.description}</p>
                        <p>
                            {serviceRequest.occupation?.name} · {serviceRequest.location?.name}
                        </p>
                        {serviceRequest.preferred_date && (
                            <p>
                                {t('requests.preferred_date')}: {serviceRequest.preferred_date}
                                {serviceRequest.preferred_time_slot
                                    ? ` (${t(`requests.time_${serviceRequest.preferred_time_slot}`, serviceRequest.preferred_time_slot)})`
                                    : ''}
                            </p>
                        )}
                        {serviceRequest.preferred_worker && (
                            <p>
                                {t('requests.preferred_worker')}: {serviceRequest.preferred_worker.display_name}
                            </p>
                        )}
                        {serviceRequest.address_summary && (
                            <p>
                                {t('requests.address')}: {serviceRequest.address_summary}
                            </p>
                        )}
                        {attachments.length > 0 && (
                            <ul className="space-y-1">
                                {attachments.map((a) => (
                                    <li key={a.id}>
                                        <a
                                            className="text-[#16A6A1] underline"
                                            href={`/requests/${serviceRequest.id}/attachments/${a.id}/download`}
                                        >
                                            {a.original_name} ({a.size_kb} KB)
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                {bookings.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('bookings.title')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y divide-[#64748B]/15">
                                {bookings.map((b) => (
                                    <li key={b.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <p className="font-semibold">{b.booking_number}</p>
                                            <p className="text-xs text-[#64748B]">{b.worker?.display_name ?? '—'}</p>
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
                        </CardContent>
                    </Card>
                )}

                {canCancel && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('requests.cancel')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={cancel} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="cancel-reason">{t('requests.cancel_reason')}</Label>
                                    <Input
                                        id="cancel-reason"
                                        value={reason}
                                        onChange={(e) => setReason(e.target.value)}
                                        maxLength={500}
                                    />
                                </div>
                                <Button type="submit" variant="outline">
                                    {t('requests.cancel')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/requests">{t('common.back')}</Link>
                </Button>
            </div>
        </AppLayout>
    );
}
