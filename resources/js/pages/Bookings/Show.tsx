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
import { AppLayout } from '@/layouts/AppLayout';
import type { BookingFinance, BookingHistoryItem, BookingItem, ComplaintItem, ReviewItem } from '@/types';

interface ShowProps {
    booking: BookingItem;
    history: BookingHistoryItem[];
    review: ReviewItem | null;
    complaints: ComplaintItem[];
    finance: BookingFinance | null;
}

const COMPLAINT_CATEGORIES = ['service_quality', 'behaviour', 'no_show', 'overcharging', 'safety', 'other'];

export default function BookingsShow({ booking, history, review, complaints, finance }: ShowProps) {
    const { t, brand } = useTranslation();
    const [cancelReason, setCancelReason] = useState('');
    const [disputeReason, setDisputeReason] = useState('');
    const [rating, setRating] = useState(5);
    const [comment, setComment] = useState('');
    const [finalAmount, setFinalAmount] = useState('');
    const [complaintCategory, setComplaintCategory] = useState(COMPLAINT_CATEGORIES[0]);
    const [complaintDescription, setComplaintDescription] = useState('');

    const submitReview = (e: FormEvent) => {
        e.preventDefault();
        router.post(`/bookings/${booking.id}/reviews`, { rating, comment: comment || undefined });
    };

    const fileComplaint = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            `/bookings/${booking.id}/complaints`,
            { category: complaintCategory, description: complaintDescription },
            {
                onSuccess: () => {
                    setComplaintDescription('');
                },
            },
        );
    };

    const patch = (action: string, data: { reason?: string; final_amount?: number } = {}) => {
        router.patch(`/bookings/${booking.id}/${action}`, data);
    };

    const confirmCompleted = (e: FormEvent) => {
        e.preventDefault();
        patch('confirm-completed', { final_amount: finalAmount !== '' ? Number(finalAmount) : undefined });
    };

    const cancel = (e: FormEvent) => {
        e.preventDefault();
        patch('cancel', { reason: cancelReason || undefined });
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
                        {booking.worker && (
                            <p>
                                {t('requests.worker')}: {booking.worker.display_name}
                                {booking.worker.phone ? ` · ${booking.worker.phone}` : ''}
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
                        {booking.quoted_amount && (
                            <p>
                                {t('bookings.quoted_amount')}: {booking.quoted_amount}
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
                        <CardTitle>{t('reviews.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        {booking.status === 'completed' && !review && (
                            <form onSubmit={submitReview} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="rating">{t('reviews.rating')}</Label>
                                    <select
                                        id="rating"
                                        value={rating}
                                        onChange={(e) => setRating(Number(e.target.value))}
                                        className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    >
                                        {[5, 4, 3, 2, 1].map((value) => (
                                            <option key={value} value={value}>
                                                {value} / 5
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="review-comment">{t('reviews.comment')}</Label>
                                    <Textarea
                                        id="review-comment"
                                        value={comment}
                                        onChange={(e) => setComment(e.target.value)}
                                        placeholder={t('reviews.comment_placeholder')}
                                        rows={3}
                                    />
                                </div>
                                <Button type="submit">{t('reviews.submit')}</Button>
                            </form>
                        )}
                        {booking.status === 'completed' && review && (
                            <div className="space-y-2">
                                <p className="font-semibold">
                                    {t('reviews.your_review')}: {review.rating} / 5
                                </p>
                                {review.comment && <p className="text-[#64748B]">{review.comment}</p>}
                                {review.worker_reply && (
                                    <p className="rounded-lg bg-[#EAF3F8] px-3 py-2">
                                        <span className="font-semibold">{t('reviews.worker_reply')}: </span>
                                        {review.worker_reply}
                                    </p>
                                )}
                            </div>
                        )}
                        {booking.status !== 'completed' && !review && (
                            <p className="text-[#64748B]">{t('reviews.only_after_completed')}</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('complaints.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <form onSubmit={fileComplaint} className="space-y-3">
                            <div className="space-y-2">
                                <Label htmlFor="complaint-category">{t('complaints.category')}</Label>
                                <select
                                    id="complaint-category"
                                    value={complaintCategory}
                                    onChange={(e) => setComplaintCategory(e.target.value)}
                                    className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                >
                                    {COMPLAINT_CATEGORIES.map((category) => (
                                        <option key={category} value={category}>
                                            {t(`complaints.categories.${category}`, category)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="complaint-description">{t('complaints.description')}</Label>
                                <Textarea
                                    id="complaint-description"
                                    value={complaintDescription}
                                    onChange={(e) => setComplaintDescription(e.target.value)}
                                    placeholder={t('complaints.description_placeholder')}
                                    required
                                    rows={3}
                                />
                            </div>
                            <Button type="submit" variant="outline">
                                {t('complaints.file_complaint')}
                            </Button>
                        </form>
                        {complaints.length > 0 && (
                            <ul className="space-y-2">
                                {complaints.map((complaint) => (
                                    <li key={complaint.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <Link href={`/complaints/${complaint.id}`} className="text-[#16A6A1] hover:underline">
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
                        {booking.status === 'accepted' && (
                            <Button type="button" onClick={() => patch('confirm')}>
                                {t('bookings.confirm')}
                            </Button>
                        )}
                        {booking.status === 'in_progress' && (
                            <form onSubmit={confirmCompleted} className="flex flex-wrap items-end gap-2">
                                <div className="space-y-1">
                                    <Label htmlFor="final-amount">{t('bookings.final_amount_hint')}</Label>
                                    <Input id="final-amount" type="number" min="0" step="0.01" value={finalAmount} onChange={(e) => setFinalAmount(e.target.value)} className="w-40" />
                                </div>
                                <Button type="submit">{t('bookings.confirm_completed')}</Button>
                            </form>
                        )}
                        {canCancel && (
                            <Button type="button" variant="outline" onClick={() => patch('cancel')}>
                                {t('bookings.cancel')}
                            </Button>
                        )}
                    </CardContent>
                </Card>

                <FinanceCard finance={finance} bookingId={booking.id} isCompleted={booking.status === 'completed'} canRecordPayment={false} />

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

                <Button asChild variant="outline">
                    <Link href="/bookings">{t('common.back')}</Link>
                </Button>
            </div>
        </AppLayout>
    );
}
