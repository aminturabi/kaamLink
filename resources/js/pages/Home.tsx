import { Head, Link } from '@inertiajs/react';
import { Globe, Lock, MapPin, Search, ShieldCheck, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { WorkerCard } from '@/components/WorkerCard';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { PublicCategory, PublicLocation, PublicOccupation, PublicWorker } from '@/types';

interface HomeProps {
    stats: {
        published_workers: number;
        categories: number;
        occupations: number;
        locations: number;
    };
    categories: PublicCategory[];
    occupations: PublicOccupation[];
    featuredWorkers: PublicWorker[];
    locations: PublicLocation[];
    searchOccupations: Array<{ id: number; slug: string; name: string }>;
    searchLocations: Array<{ id: number; slug: string; name: string }>;
    filters: {
        q: string;
        occupation: string;
        location_id: number | null;
    };
}

export default function Home({ stats, categories, occupations, featuredWorkers, locations, searchOccupations, searchLocations }: HomeProps) {
    const { t, brand } = useTranslation();

    const pillars = [
        {
            icon: ShieldCheck,
            title: t('public.home.why1_title'),
            description: t('public.home.why1_desc'),
        },
        {
            icon: Lock,
            title: t('public.home.why2_title'),
            description: t('public.home.why2_desc'),
        },
        {
            icon: Globe,
            title: t('public.home.why3_title'),
            description: t('public.home.why3_desc'),
        },
    ];

    const steps = [
        { title: t('public.home.how_step1_title'), description: t('public.home.how_step1_desc') },
        { title: t('public.home.how_step2_title'), description: t('public.home.how_step2_desc') },
        { title: t('public.home.how_step3_title'), description: t('public.home.how_step3_desc') },
    ];

    const statItems = [
        { value: stats.published_workers, label: t('public.home.stats_workers') },
        { value: stats.categories, label: t('public.home.stats_categories') },
        { value: stats.occupations, label: t('public.home.stats_occupations') },
        { value: stats.locations, label: t('public.home.stats_locations') },
    ];

    return (
        <AppLayout>
            <Head title={`${brand.name} — ${brand.tagline}`} />

            <section className="bg-[#142B45] text-white">
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                    <div className="max-w-3xl text-start">
                        <Badge className="bg-[#16A6A1]/20 text-[#EAF3F8]">{t('hero.badge')}</Badge>
                        <h1 className="mt-5 text-3xl font-bold tracking-tight sm:text-5xl">{t('hero.title')}</h1>
                        <p className="mt-4 text-base leading-relaxed text-[#EAF3F8]/85 sm:text-lg">
                            {t('hero.subtitle')}
                        </p>
                    </div>

                    <form
                        method="get"
                        action="/workers"
                        className="mt-8 grid gap-3 rounded-xl bg-white p-3 text-[#142B45] sm:grid-cols-[1fr_220px_220px_auto]"
                    >
                        <div className="relative">
                            <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#64748B]" aria-hidden />
                            <Input
                                name="q"
                                placeholder={t('public.search.placeholder')}
                                aria-label={t('public.search.title')}
                                className="ps-9"
                            />
                        </div>
                        <select
                            name="occupation"
                            aria-label={t('public.search.occupation_label')}
                            defaultValue=""
                            className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm"
                        >
                            <option value="">{t('public.search.all_occupations')}</option>
                            {searchOccupations.map((occ) => (
                                <option key={occ.id} value={occ.slug}>
                                    {occ.name}
                                </option>
                            ))}
                        </select>
                        <select
                            name="location_id"
                            aria-label={t('public.search.location_label')}
                            defaultValue=""
                            className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm"
                        >
                            <option value="">{t('public.search.all_locations')}</option>
                            {searchLocations.map((loc) => (
                                <option key={loc.id} value={loc.id}>
                                    {loc.name}
                                </option>
                            ))}
                        </select>
                        <Button type="submit" variant="teal" size="lg">
                            {t('public.search.button')}
                        </Button>
                    </form>

                    <div className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {statItems.map((stat) => (
                            <div key={stat.label} className="rounded-xl bg-white/10 px-4 py-3">
                                <div className="text-2xl font-bold">{stat.value}</div>
                                <div className="text-xs text-[#EAF3F8]/80">{stat.label}</div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <h2 className="text-start text-2xl font-bold text-[#142B45]">{t('public.home.how_title')}</h2>
                <div className="mt-8 grid gap-6 sm:grid-cols-3">
                    {steps.map((step) => (
                        <Card key={step.title}>
                            <CardHeader>
                                <CardTitle>{step.title}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm leading-relaxed text-[#64748B]">{step.description}</p>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 className="text-start text-2xl font-bold text-[#142B45]">
                            {t('public.home.categories_title')}
                        </h2>
                        <p className="mt-1 text-sm text-[#64748B]">{t('public.home.categories_subtitle')}</p>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href="/categories">{t('nav.categories')}</Link>
                    </Button>
                </div>
                {categories.length === 0 ? (
                    <p className="mt-6 text-sm text-[#64748B]">{t('public.categories.empty')}</p>
                ) : (
                    <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {categories.map((category) => (
                            <Link key={category.id} href={`/categories/${category.slug}`}>
                                <Card className="h-full transition-colors hover:border-[#16A6A1]">
                                    <CardContent className="pt-6">
                                        <h3 className="font-bold text-[#142B45]">{category.name}</h3>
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
            </section>

            {occupations.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                    <h2 className="text-start text-2xl font-bold text-[#142B45]">
                        {t('public.home.occupations_title')}
                    </h2>
                    <p className="mt-1 text-sm text-[#64748B]">{t('public.home.occupations_subtitle')}</p>
                    <div className="mt-8 flex flex-wrap gap-2">
                        {occupations.map((occupation) => (
                            <Link key={occupation.id} href={`/occupations/${occupation.slug}`}>
                                <Badge variant="ice" className="px-3 py-1.5 text-sm hover:bg-[#16A6A1]/20">
                                    {occupation.name} ({occupation.published_workers_count ?? 0})
                                </Badge>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <h2 className="text-start text-2xl font-bold text-[#142B45]">
                    {t('public.home.featured_title')}
                </h2>
                <p className="mt-1 text-sm text-[#64748B]">{t('public.home.featured_subtitle')}</p>
                {featuredWorkers.length === 0 ? (
                    <p className="mt-6 text-sm text-[#64748B]">{t('public.home.featured_empty')}</p>
                ) : (
                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {featuredWorkers.map((worker) => (
                            <WorkerCard key={worker.id} worker={worker} />
                        ))}
                    </div>
                )}
                <div className="mt-8">
                    <Button asChild variant="outline">
                        <Link href="/workers">{t('nav.workers')}</Link>
                    </Button>
                </div>
            </section>

            {locations.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                    <h2 className="text-start text-2xl font-bold text-[#142B45]">
                        {t('public.home.locations_title')}
                    </h2>
                    <p className="mt-1 text-sm text-[#64748B]">{t('public.home.locations_subtitle')}</p>
                    <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {locations.map((location) => (
                            <Link key={location.id} href={`/workers?location_id=${location.id}`}>
                                <Card className="h-full transition-colors hover:border-[#16A6A1]">
                                    <CardContent className="flex items-center gap-2 pt-6">
                                        <MapPin className="h-4 w-4 shrink-0 text-[#16A6A1]" aria-hidden />
                                        <div>
                                            <div className="font-semibold text-[#142B45]">{location.name}</div>
                                            <div className="text-xs text-[#64748B]">
                                                {location.published_workers_count ?? 0}{' '}
                                                {t('public.categories.workers')}
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <h2 className="text-start text-2xl font-bold text-[#142B45]">{t('features.title')}</h2>
                <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {pillars.map((pillar) => {
                        const Icon = pillar.icon;
                        return (
                            <Card key={pillar.title}>
                                <CardHeader>
                                    <div className="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-[#EAF3F8] text-[#16A6A1]">
                                        <Icon className="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <CardTitle className="pt-2">{pillar.title}</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-sm leading-relaxed text-[#64748B]">{pillar.description}</p>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            </section>

            <section className="bg-[#142B45] text-white">
                <div className="mx-auto max-w-7xl px-4 py-14 text-center sm:px-6 lg:px-8">
                    <Users className="mx-auto h-8 w-8 text-[#16A6A1]" aria-hidden />
                    <h2 className="mt-4 text-2xl font-bold">{t('public.home.cta_title')}</h2>
                    <p className="mx-auto mt-2 max-w-xl text-sm text-[#EAF3F8]/85">{t('public.home.cta_subtitle')}</p>
                    <div className="mt-6 flex flex-wrap justify-center gap-3">
                        <Button asChild variant="teal" size="lg">
                            <Link href="/register">{t('public.home.cta_workers')}</Link>
                        </Button>
                        <Button
                            asChild
                            variant="outline"
                            size="lg"
                            className="border-white/30 bg-transparent text-white hover:bg-white/10"
                        >
                            <Link href="/workers">{t('nav.workers')}</Link>
                        </Button>
                    </div>
                </div>
            </section>
        </AppLayout>
    );
}
