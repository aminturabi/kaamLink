import { Head, Link } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { PublicCategory } from '@/types';

export default function CategoriesIndex({ categories }: { categories: PublicCategory[] }) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${t('public.categories.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold text-[#142B45]">{t('public.categories.title')}</h1>
                <p className="mt-1 text-sm text-[#64748B]">{t('public.categories.subtitle')}</p>

                {categories.length === 0 ? (
                    <p className="mt-8 text-sm text-[#64748B]">{t('public.categories.empty')}</p>
                ) : (
                    <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {categories.map((category) => (
                            <Link key={category.id} href={`/categories/${category.slug}`}>
                                <Card className="h-full transition-colors hover:border-[#16A6A1]">
                                    <CardContent className="pt-6">
                                        <h2 className="font-bold text-[#142B45]">{category.name}</h2>
                                        {category.description && (
                                            <p className="mt-1 line-clamp-2 text-sm text-[#64748B]">
                                                {category.description}
                                            </p>
                                        )}
                                        <p className="mt-3 text-xs text-[#64748B]">
                                            {category.published_workers_count ?? 0} {t('public.categories.workers')} ·{' '}
                                            {category.occupations_count ?? 0} {t('public.categories.occupations')}
                                        </p>
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
