import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { RequestAttachmentItem, ServiceRequestItem } from '@/types';

interface Props {
    serviceRequest: ServiceRequestItem;
    attachments: RequestAttachmentItem[];
    canRespond: boolean;
}

export default function WorkerRequestsShow({ serviceRequest, attachments, canRespond }: Props) {
    const { t, brand } = useTranslation();
    const [note, setNote] = useState('');

    const decline = (e: FormEvent) => {
        e.preventDefault();
        router.post(`/worker/requests/${serviceRequest.id}/decline`, { note: note || undefined });
    };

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
                        {attachments.length > 0 && (
                            <ul className="space-y-1">
                                {attachments.map((a) => (
                                    <li key={a.id} className="text-[#64748B]">
                                        {a.original_name} ({a.size_kb} KB)
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                {canRespond && (
                    <Card>
                        <CardContent className="flex flex-wrap gap-2 pt-6">
                            <Button type="button" onClick={() => router.post(`/worker/requests/${serviceRequest.id}/accept`)}>
                                {t('requests.accept')}
                            </Button>
                        </CardContent>
                    </Card>
                )}

                {canRespond && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('requests.decline')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={decline} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="decline-note">{t('requests.decline_note')}</Label>
                                    <Textarea
                                        id="decline-note"
                                        value={note}
                                        onChange={(e) => setNote(e.target.value)}
                                        rows={2}
                                        maxLength={500}
                                    />
                                </div>
                                <Button type="submit" variant="outline">
                                    {t('requests.decline')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/worker/requests">{t('common.back')}</Link>
                </Button>
            </div>
        </AppLayout>
    );
}
