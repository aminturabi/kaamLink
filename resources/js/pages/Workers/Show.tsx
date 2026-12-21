import { Head, Link } from '@inertiajs/react';
import { MapPin, ShieldCheck, Star } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { WorkerCard } from '@/components/WorkerCard';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { Paginated, PublicWorker, ReviewItem } from '@/types';

export default function WorkerShow({ worker, relatedWorkers, reviews }: { worker: PublicWorker; relatedWorkers: PublicWorker[]; reviews: Paginated<ReviewItem> }) {
    const { t, brand } = useTranslation();
    const rating = Number(worker.average_rating);

    return (
        <AppLayout>
            <Head title={`${worker.display_name} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <Link href="/workers" className="text-sm text-[#16A6A1] hover:underline">
                    ← {t('public.workers.title')}
                </Link>

                <Card className="mt-4">
                    <CardContent className="space-y-5 pt-6">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h1 className="text-2xl font-bold text-[#142B45]">{worker.display_name}</h1>
                                {worker.headline && <p className="mt-1 text-[#64748B]">{worker.headline}</p>}
                            </div>
                            <Badge variant="teal">
                                <ShieldCheck className="me-1 h-3 w-3" aria-hidden />
                                {t('public.worker.verified_badge')}
                            </Badge>
                        </div>

                        <div className="flex flex-wrap gap-x-6 gap-y-2 text-sm text-[#64748B]">
                            <span className="inline-flex items-center gap-1">
                                <Star className="h-4 w-4 text-[#16A6A1]" aria-hidden />
                                {rating > 0 ? rating.toFixed(1) : t('public.workers.no_reviews')}
                            </span>
                            <span>
                                {worker.experience_years} {t('public.workers.experience_years')}
                            </span>
                            <span>
                                {worker.total_completed_jobs} {t('public.workers.jobs_completed')}
                            </span>
                            <span>{t(`public.workers.${worker.availability_status}`, worker.availability_status)}</span>
                        </div>

                        <div>
                            <h2 className="text-sm font-semibold text-[#142B45]">{t('public.worker.occupations')}</h2>
                            <div className="mt-2 flex flex-wrap gap-1">
                                {worker.occupations.map((occ) => (
                                    <Link key={occ.id} href={`/occupations/${occ.slug}`}>
                                        <Badge variant="ice" className="hover:bg-[#16A6A1]/20">
                                            {occ.name}
                                            {occ.is_primary ? ' ★' : ''}
                                        </Badge>
                                    </Link>
                                ))}
                            </div>
                        </div>

                        <div>
                            <h2 className="text-sm font-semibold text-[#142B45]">{t('public.worker.locations')}</h2>
                            <div className="mt-2 flex flex-wrap gap-1">
                                {worker.locations.map((loc) => (
                                    <Badge key={loc.id} variant="default">
                                        <MapPin className="me-1 h-3 w-3" aria-hidden />
                                        {loc.name}
                                    </Badge>
                                ))}
                            </div>
                        </div>

                        <div>
                            <p className="text-sm leading-relaxed text-[#64748B]">
                                {worker.bio ?? t('public.worker.no_bio')}
                            </p>
                        </div>

                        <p className="rounded-lg bg-[#EAF3F8] px-4 py-3 text-xs leading-relaxed text-[#64748B]">
                            {t('public.worker.contact_note')}
                        </p>
                    </CardContent>
                </Card>

                {relatedWorkers.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-bold text-[#142B45]">{t('public.workers.related_title')}</h2>
                        <div className="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                            {relatedWorkers.map((related) => (
                                <WorkerCard key={related.id} worker={related} />
                            ))}
                        </div>
                    </section>
                )}

                <section className="mt-10">
                    <h2 className="text-xl font-bold text-[#142B45]">
                        {t('reviews.title')} ({worker.reviews_count})
                    </h2>
                    {reviews.data.length === 0 ? (
                        <p className="mt-4 text-sm text-[#64748B]">{t('reviews.no_reviews')}</p>
                    ) : (
                        <div className="mt-6 space-y-4">
                            {reviews.data.map((review) => (
                                <Card key={review.id}>
                                    <CardContent className="space-y-2 pt-6 text-sm">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-semibold text-[#142B45]">{review.reviewer_name ?? '—'}</span>
                                            <span className="inline-flex items-center gap-1 text-[#16A6A1]">
                                                <Star className="h-4 w-4" aria-hidden />
                                                {review.rating} / 5
                                            </span>
                                        </div>
                                        {review.comment && <p className="text-[#64748B]">{review.comment}</p>}
                                        {review.worker_reply && (
                                            <p className="rounded-lg bg-[#EAF3F8] px-3 py-2 text-[#142B45]">
                                                <span className="font-semibold">{t('reviews.worker_reply')}: </span>
                                                {review.worker_reply}
                                            </p>
                                        )}
                                        <p className="text-xs text-[#64748B]">{review.created_at}</p>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
