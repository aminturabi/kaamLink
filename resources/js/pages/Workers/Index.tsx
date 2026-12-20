import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { WorkerCard } from '@/components/WorkerCard';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { Paginated, PublicWorker } from '@/types';

interface FilterOption {
    id: number;
    slug: string;
    name: string;
    category_id?: number;
    parent_id?: number | null;
}

interface WorkersIndexProps {
    workers: Paginated<PublicWorker>;
    filters: {
        q: string;
        category: string;
        occupation: string;
        location_id: number | null;
        province_id: number | null;
        district_id: number | null;
        city_id: number | null;
        locality_id: number | null;
        availability: string;
        min_rating: number | null;
        min_experience: number | null;
        verified: string;
        sort: string;
    };
    categories: FilterOption[];
    occupations: FilterOption[];
    locations: Record<string, FilterOption[]>;
    availabilityStatuses: string[];
}

export default function WorkersIndex({ workers, filters, categories, occupations, locations, availabilityStatuses }: WorkersIndexProps) {
    const { t, brand } = useTranslation();
    const [q, setQ] = useState(filters.q);
    const [category, setCategory] = useState(filters.category);
    const [occupation, setOccupation] = useState(filters.occupation);
    const [cityId, setCityId] = useState(filters.city_id ? String(filters.city_id) : '');
    const [availability, setAvailability] = useState(filters.availability);
    const [minRating, setMinRating] = useState(filters.min_rating !== null ? String(filters.min_rating) : '');
    const [minExperience, setMinExperience] = useState(filters.min_experience !== null ? String(filters.min_experience) : '');
    const [sort, setSort] = useState(filters.sort);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/workers',
            {
                q: q || undefined,
                category: category || undefined,
                occupation: occupation || undefined,
                city_id: cityId || undefined,
                availability: availability || undefined,
                min_rating: minRating || undefined,
                min_experience: minExperience || undefined,
                sort: sort || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const clearFilters = () => {
        setQ('');
        setCategory('');
        setOccupation('');
        setCityId('');
        setAvailability('');
        setMinRating('');
        setMinExperience('');
        setSort('rating');
        router.get('/workers');
    };

    const visibleOccupations = category
        ? occupations.filter((occ) => {
              const cat = categories.find((c) => c.slug === category || String(c.id) === category);
              return cat ? occ.category_id === cat.id : true;
          })
        : occupations;

    return (
        <AppLayout>
            <Head title={`${t('public.workers.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('public.workers.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('public.workers.subtitle')}</p>
                </div>

                <Card className="mt-6">
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <Input
                                placeholder={t('public.search.placeholder')}
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                aria-label={t('public.search.title')}
                            />
                            <select
                                value={category}
                                onChange={(e) => {
                                    setCategory(e.target.value);
                                    setOccupation('');
                                }}
                                aria-label={t('nav.categories')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('nav.categories')}</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.slug}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={occupation}
                                onChange={(e) => setOccupation(e.target.value)}
                                aria-label={t('public.search.occupation_label')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('public.search.all_occupations')}</option>
                                {visibleOccupations.map((o) => (
                                    <option key={o.id} value={o.slug}>
                                        {o.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={cityId}
                                onChange={(e) => setCityId(e.target.value)}
                                aria-label={t('public.search.location_label')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('public.search.all_locations')}</option>
                                {(locations.city ?? []).map((loc) => (
                                    <option key={loc.id} value={loc.id}>
                                        {loc.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={availability}
                                onChange={(e) => setAvailability(e.target.value)}
                                aria-label={t('public.workers.availability')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('public.workers.availability')}</option>
                                {availabilityStatuses.map((s) => (
                                    <option key={s} value={s}>
                                        {t(`public.workers.${s}`, s)}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={minRating}
                                onChange={(e) => setMinRating(e.target.value)}
                                aria-label={t('public.workers.min_rating')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('public.workers.min_rating')}</option>
                                <option value="3">3+</option>
                                <option value="4">4+</option>
                                <option value="4.5">4.5+</option>
                            </select>
                            <select
                                value={minExperience}
                                onChange={(e) => setMinExperience(e.target.value)}
                                aria-label={t('public.workers.min_experience')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('public.workers.min_experience')}</option>
                                <option value="1">1+</option>
                                <option value="3">3+</option>
                                <option value="5">5+</option>
                                <option value="10">10+</option>
                            </select>
                            <select
                                value={sort}
                                onChange={(e) => setSort(e.target.value)}
                                aria-label={t('public.workers.sort_rating')}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="rating">{t('public.workers.sort_rating')}</option>
                                <option value="experience">{t('public.workers.sort_experience')}</option>
                                <option value="newest">{t('public.workers.sort_newest')}</option>
                            </select>
                            <div className="flex gap-2 sm:col-span-2 lg:col-span-4">
                                <Button type="submit">{t('public.workers.filters')}</Button>
                                <Button type="button" variant="outline" onClick={clearFilters}>
                                    {t('public.workers.clear')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <p className="mt-6 text-sm text-[#64748B]">
                    {workers.total} {t('public.workers.results')}
                </p>

                {workers.data.length === 0 ? (
                    <Card className="mt-4">
                        <CardContent className="py-10 text-center">
                            <p className="text-sm text-[#64748B]">{t('public.workers.empty')}</p>
                            <Button asChild variant="outline" className="mt-4">
                                <Link href="/workers">{t('public.workers.clear')}</Link>
                            </Button>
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
