import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { BookingItem, RequestAttachmentItem, ServiceRequestItem } from '@/types';

interface AssignmentRow {
    id: number;
    worker: string | null;
    status: string;
    responded_at: string | null;
    notes: string | null;
}

interface WorkerOption {
    id: number;
    display_name: string;
}

interface Props {
    serviceRequest: ServiceRequestItem;
    attachments: RequestAttachmentItem[];
    bookings: BookingItem[];
    assignments: AssignmentRow[];
    assignableWorkers: WorkerOption[];
}

export default function AdminRequestsShow({ serviceRequest, attachments, bookings, assignments, assignableWorkers }: Props) {
    const { t, brand } = useTranslation();
    const [workerId, setWorkerId] = useState('');

    const assign = (e: FormEvent) => {
        e.preventDefault();
        router.post(`/admin/requests/${serviceRequest.id}/assign`, { worker_profile_id: Number(workerId) });
    };

    const canAssign = serviceRequest.status === 'open' || serviceRequest.status === 'assigned';

    return (
        <AdminLayout>
            <Head title={`${serviceRequest.request_number} — ${brand.name}`} />

            <div className="space-y-6 p-6">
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
                            </p>
                        )}
                        {serviceRequest.customer && (
                            <p>
                                {t('requests.customer')}: {serviceRequest.customer.name}
                                {serviceRequest.customer.phone ? ` · ${serviceRequest.customer.phone}` : ''}
                                {serviceRequest.customer.email ? ` · ${serviceRequest.customer.email}` : ''}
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
                                            href={`/admin/requests/${serviceRequest.id}/attachments/${a.id}/download`}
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
                                                <Link href={`/admin/bookings/${b.id}`}>{t('common.view')}</Link>
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                {assignments.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.bookings.assignments')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-2 text-sm">
                                {assignments.map((a) => (
                                    <li key={a.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <span>
                                            {a.worker ?? '—'} — <strong>{a.status}</strong>
                                            {a.notes ? ` — ${a.notes}` : ''}
                                        </span>
                                        <span className="text-xs text-[#64748B]">{a.responded_at ?? ''}</span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                {canAssign && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.requests.assign')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={assign} className="flex flex-wrap items-end gap-3">
                                <div className="space-y-2">
                                    <Label htmlFor="worker">{t('admin.requests.assign_worker')}</Label>
                                    <select
                                        id="worker"
                                        value={workerId}
                                        onChange={(e) => setWorkerId(e.target.value)}
                                        className="rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                        required
                                    >
                                        <option value="">—</option>
                                        {assignableWorkers.map((w) => (
                                            <option key={w.id} value={w.id}>
                                                {w.display_name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <Button type="submit">{t('admin.requests.assign')}</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/admin/requests">{t('common.back')}</Link>
                </Button>
            </div>
        </AdminLayout>
    );
}
