import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FinanceCard } from '@/components/FinanceCard';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { BookingFinance, BookingHistoryItem, BookingItem, ComplaintItem, ReviewItem } from '@/types';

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
    booking: BookingItem;
    history: BookingHistoryItem[];
    assignments: AssignmentRow[];
    assignableWorkers: WorkerOption[];
    review: ReviewItem | null;
    complaints: ComplaintItem[];
    finance: BookingFinance | null;
}

export default function AdminBookingsShow({ booking, history, assignments, assignableWorkers, review, complaints, finance }: Props) {
    const { t, brand } = useTranslation();
    const [workerId, setWorkerId] = useState('');
    const [cancelReason, setCancelReason] = useState('');
    const [disputeNote, setDisputeNote] = useState('');

    const reassign = (e: FormEvent) => {
        e.preventDefault();
        router.post(`/admin/bookings/${booking.id}/reassign`, { worker_profile_id: Number(workerId) });
    };

    const cancel = (e: FormEvent) => {
        e.preventDefault();
        router.patch(`/admin/bookings/${booking.id}/cancel`, { reason: cancelReason || undefined });
    };

    const resolveDispute = (e: FormEvent) => {
        e.preventDefault();
        router.patch(`/admin/bookings/${booking.id}/resolve-dispute`, { note: disputeNote || undefined });
    };

    const canCancel = ['pending', 'accepted', 'confirmed', 'in_progress', 'disputed'].includes(booking.status);

    return (
        <AdminLayout>
            <Head title={`${booking.booking_number} — ${brand.name}`} />

            <div className="space-y-6 p-6">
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
                                {booking.customer.email ? ` · ${booking.customer.email}` : ''}
                            </p>
                        )}
                        {booking.worker && (
                            <p>
                                {t('requests.worker')}: {booking.worker.display_name}
                                {booking.worker.phone ? ` · ${booking.worker.phone}` : ''}
                                {booking.worker.email ? ` · ${booking.worker.email}` : ''}
                            </p>
                        )}
                        {booking.service_request?.description && <p>{booking.service_request.description}</p>}
                        {booking.service_request?.address_summary && (
                            <p>
                                {t('requests.address')}: {booking.service_request.address_summary}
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
                            <Link href={`/admin/bookings/${booking.id}/conversation`}>
                                {t('messages.conversation')}
                            </Link>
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

                {booking.status === 'pending' && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.bookings.reassign')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={reassign} className="flex flex-wrap items-end gap-3">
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
                                <Button type="submit">{t('admin.bookings.reassign')}</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {booking.status === 'disputed' && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.bookings.resolve_dispute')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={resolveDispute} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="dispute-note">{t('bookings.note')}</Label>
                                    <Textarea
                                        id="dispute-note"
                                        value={disputeNote}
                                        onChange={(e) => setDisputeNote(e.target.value)}
                                        rows={3}
                                        maxLength={1000}
                                    />
                                </div>
                                <Button type="submit">{t('admin.bookings.resolve_dispute')}</Button>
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
                                        value={cancelReason}
                                        onChange={(e) => setCancelReason(e.target.value)}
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

                <Card>
                    <CardHeader>
                        <CardTitle>{t('reviews.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        {review ? (
                            <div className="space-y-2">
                                <p>
                                    {review.reviewer_name ?? '—'}: {review.rating} / 5
                                    {review.is_hidden ? ` · ${t('reviews.hidden')}` : ''}
                                </p>
                                {review.comment && <p className="text-[#64748B]">{review.comment}</p>}
                                <Button asChild variant="outline">
                                    <Link href="/admin/reviews">{t('admin.reviews.title')}</Link>
                                </Button>
                            </div>
                        ) : (
                            <p className="text-[#64748B]">{t('admin.reviews.empty')}</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('complaints.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        {complaints.length === 0 ? (
                            <p className="text-[#64748B]">{t('admin.complaints.empty')}</p>
                        ) : (
                            <ul className="space-y-2">
                                {complaints.map((complaint) => (
                                    <li key={complaint.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <Link href={`/admin/complaints/${complaint.id}`} className="text-[#16A6A1] hover:underline">
                                            {t(`complaints.categories.${complaint.category}`, complaint.category)} ·{' '}
                                            {t(`complaints.${complaint.status}`, complaint.status)}
                                        </Link>
                                        <span className="text-xs text-[#64748B]">{complaint.created_at}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <FinanceCard finance={finance} bookingId={booking.id} isCompleted={booking.status === 'completed'} canRecordPayment />

                <Button asChild variant="outline">
                    <Link href="/admin/bookings">{t('common.back')}</Link>
                </Button>
            </div>
        </AdminLayout>
    );
}
