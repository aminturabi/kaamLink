import { Link } from '@inertiajs/react';
import { ShieldCheck, Star } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import type { PublicWorker } from '@/types';

/**
 * Public worker card. Renders only public fields — the PublicWorker type
 * has no phone, email, address, or document fields at all.
 */
export function WorkerCard({ worker }: { worker: PublicWorker }) {
    const { t } = useTranslation();
    const rating = Number(worker.average_rating);

    return (
        <Card className="flex flex-col">
            <CardContent className="flex flex-1 flex-col gap-3 pt-6">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h3 className="text-base font-bold text-[#142B45]">{worker.display_name}</h3>
                        {worker.headline && <p className="mt-0.5 text-sm text-[#64748B]">{worker.headline}</p>}
                    </div>
                    <Badge variant="teal" className="shrink-0">
                        <ShieldCheck className="me-1 h-3 w-3" aria-hidden />
                        {t('public.worker.verified_badge')}
                    </Badge>
                </div>

                {worker.bio && <p className="line-clamp-2 text-sm leading-relaxed text-[#64748B]">{worker.bio}</p>}

                <div className="flex flex-wrap gap-1">
                    {worker.occupations.map((occ) => (
                        <Badge key={occ.id} variant="ice">
                            {occ.name}
                        </Badge>
                    ))}
                </div>

                <div className="flex flex-wrap gap-1">
                    {worker.locations.map((loc) => (
                        <Badge key={loc.id} variant="default">
                            {loc.name}
                        </Badge>
                    ))}
                </div>

                <div className="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-[#64748B]">
                    <span className="inline-flex items-center gap-1">
                        <Star className="h-3.5 w-3.5 text-[#16A6A1]" aria-hidden />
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

                <Button asChild variant="outline" size="sm" className="mt-2 w-full">
                    <Link href={`/workers/${worker.id}`}>{t('public.workers.view_profile')}</Link>
                </Button>
            </CardContent>
        </Card>
    );
}
