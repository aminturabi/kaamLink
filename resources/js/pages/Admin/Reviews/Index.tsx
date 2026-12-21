import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated, ReviewItem } from '@/types';

interface Props {
    reviews: Paginated<ReviewItem>;
    status: string;
}

export default function AdminReviewsIndex({ reviews, status }: Props) {
    const { t, brand } = useTranslation();
    const [filter, setFilter] = useState(status);

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/reviews', { status: filter || undefined }, { preserveState: true, replace: true });
    };

    const toggleHidden = (review: ReviewItem) => {
        router.patch(`/admin/reviews/${review.id}/${review.is_hidden ? 'unhide' : 'hide'}`);
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.reviews.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('admin.reviews.title')}</h1>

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
                                    <option value="visible">{t('admin.common.active')}</option>
                                    <option value="hidden">{t('reviews.hidden')}</option>
                                </select>
                            </div>
                            <Button type="submit">{t('admin.common.filter')}</Button>
                        </form>
                    </CardContent>
                </Card>

                {reviews.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-[#64748B]">{t('admin.reviews.empty')}</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.reviews.title')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {reviews.data.map((review) => (
                                <div key={review.id} className="space-y-2 border-b border-[#64748B]/10 pb-4 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-semibold">
                                            {review.worker_name ?? '—'} · {review.rating} / 5
                                            {review.is_hidden ? ` · ${t('reviews.hidden')}` : ''}
                                        </span>
                                        <Button type="button" variant="outline" onClick={() => toggleHidden(review)}>
                                            {review.is_hidden ? t('admin.reviews.unhide') : t('admin.reviews.hide')}
                                        </Button>
                                    </div>
                                    <p>
                                        {review.reviewer_name ?? '—'} · {review.booking_number}
                                    </p>
                                    {review.comment && <p className="text-[#64748B]">{review.comment}</p>}
                                    {review.worker_reply && (
                                        <p className="rounded-lg bg-[#EAF3F8] px-3 py-2">
                                            <span className="font-semibold">{t('reviews.worker_reply')}: </span>
                                            {review.worker_reply}
                                        </p>
                                    )}
                                    <p className="text-xs text-[#64748B]">{review.created_at}</p>
                                </div>
                            ))}
                            <Pagination links={reviews.links} />
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/admin">{t('common.back')}</Link>
                </Button>
            </div>
        </AdminLayout>
    );
}
