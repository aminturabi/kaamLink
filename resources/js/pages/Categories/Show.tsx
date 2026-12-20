import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { WorkerCard } from '@/components/WorkerCard';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { Paginated, PublicCategory, PublicOccupation, PublicWorker } from '@/types';

export default function CategoryShow({
    category,
    occupations,
    workers,
}: {
    category: PublicCategory;
    occupations: PublicOccupation[];
    workers: Paginated<PublicWorker>;
}) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${category.name} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <Link href="/categories" className="text-sm text-[#16A6A1] hover:underline">
                    ← {t('public.categories.title')}
                </Link>
                <h1 className="mt-4 text-2xl font-bold text-[#142B45]">{category.name}</h1>
                {category.description && <p className="mt-1 text-sm text-[#64748B]">{category.description}</p>}

                {occupations.length > 0 && (
                    <div className="mt-6 flex flex-wrap gap-2">
                        {occupations.map((occupation) => (
                            <Link key={occupation.id} href={`/occupations/${occupation.slug}`}>
                                <Badge variant="ice" className="px-3 py-1.5 text-sm hover:bg-[#16A6A1]/20">
                                    {occupation.name} ({occupation.published_workers_count ?? 0})
                                </Badge>
                            </Link>
                        ))}
                    </div>
                )}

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
