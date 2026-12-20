import { Head, Link } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { WorkerCard } from '@/components/WorkerCard';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { Paginated, PublicOccupation, PublicWorker } from '@/types';

export default function OccupationShow({ occupation, workers }: { occupation: PublicOccupation; workers: Paginated<PublicWorker> }) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${occupation.name} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                {occupation.category && (
                    <Link href={`/categories/${occupation.category.slug}`} className="text-sm text-[#16A6A1] hover:underline">
                        ← {occupation.category.name}
                    </Link>
                )}
                <h1 className="mt-4 text-2xl font-bold text-[#142B45]">{occupation.name}</h1>
                {occupation.description && <p className="mt-1 text-sm text-[#64748B]">{occupation.description}</p>}

                <p className="mt-8 text-sm text-[#64748B]">
                    {workers.total} {t('public.workers.results')}
                </p>

                {workers.data.length === 0 ? (
                    <Card className="mt-4">
                        <CardContent className="py-10 text-center">
                            <p className="text-sm text-[#64748B]">{t('public.home.featured_empty')}</p>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {workers.data.map((worker) => (
                            <WorkerCard key={worker.id} worker={worker} />
                        ))}
                    </div>
                )}

                <Pagination links={workers.links} />
            </div>
        </AppLayout>
    );
}
