import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed, type Paginated } from '@/types';

interface WorkerRow {
    id: number;
    display_name: string;
    headline: string | null;
    experience_years: number;
    verification_status: string;
    publication_status: string;
    availability_status: string;
    average_rating: string;
    total_completed_jobs: number;
    occupations: Array<LocalizedNamed & { id: number; is_primary: boolean }>;
    locations: Array<LocalizedNamed & { id: number; type: string; is_primary: boolean }>;
}

export default function WorkersIndex({
    workers,
    verificationStatuses,
    publicationStatuses,
    availabilityStatuses,
    filters,
}: {
    workers: Paginated<WorkerRow>;
    verificationStatuses: string[];
    publicationStatuses: string[];
    availabilityStatuses: string[];
    filters: {
        search: string;
        verification_status: string;
        publication_status: string;
        availability_status: string;
    };
}) {
    const { t, locale, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [verification, setVerification] = useState(filters.verification_status);
    const [publication, setPublication] = useState(filters.publication_status);
    const [availability, setAvailability] = useState(filters.availability_status);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/workers',
            {
                search: search || undefined,
                verification_status: verification || undefined,
                publication_status: publication || undefined,
                availability_status: availability || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.workers.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.workers.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.workers.subtitle')}</p>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-5">
                            <Input
                                placeholder={t('admin.common.search')}
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            <select
                                value={verification}
                                onChange={(e) => setVerification(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.workers.verification')}</option>
                                {verificationStatuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={publication}
                                onChange={(e) => setPublication(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.workers.publication')}</option>
                                {publicationStatuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={availability}
                                onChange={(e) => setAvailability(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.workers.availability')}</option>
                                {availabilityStatuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1">
                                    {t('admin.common.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setSearch('');
                                        setVerification('');
                                        setPublication('');
                                        setAvailability('');
                                        router.get('/admin/workers');
                                    }}
                                >
                                    {t('admin.common.reset')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="overflow-x-auto pt-6">
                        {workers.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('admin.workers.display_name')}</th>
                                        <th className="pb-3 text-start">{t('admin.workers.occupations')}</th>
                                        <th className="pb-3 text-start">{t('admin.workers.locations')}</th>
                                        <th className="pb-3 text-start">{t('admin.workers.verification')}</th>
                                        <th className="pb-3 text-start">{t('admin.workers.publication')}</th>
                                        <th className="pb-3 text-start">{t('admin.workers.availability')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {workers.data.map((worker) => (
                                        <tr key={worker.id} className="hover:bg-[#EAF3F8]/40">
                                            <td className="py-3">
                                                <div className="font-semibold text-[#142B45]">
                                                    {worker.display_name}
                                                </div>
                                                {worker.headline && (
                                                    <div className="text-xs text-[#64748B]">{worker.headline}</div>
                                                )}
                                            </td>
                                            <td className="py-3">
                                                <div className="flex flex-wrap gap-1">
                                                    {worker.occupations.map((occ) => (
                                                        <Badge key={occ.id} variant="ice">
                                                            {localizedName(occ, locale)}
                                                        </Badge>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="py-3">
                                                <div className="flex flex-wrap gap-1">
                                                    {worker.locations.map((loc) => (
                                                        <Badge key={loc.id} variant="ice">
                                                            {localizedName(loc, locale)}
                                                        </Badge>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="py-3">
                                                <Badge variant={worker.verification_status === 'approved' ? 'teal' : 'ice'}>
                                                    {worker.verification_status}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <Badge variant={worker.publication_status === 'published' ? 'teal' : 'ice'}>
                                                    {worker.publication_status}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <Badge variant="default">{worker.availability_status}</Badge>
                                            </td>
                                            <td className="py-3">
                                                <Link
                                                    href={`/admin/workers/${worker.id}`}
                                                    className="font-medium text-[#16A6A1] hover:underline"
                                                >
                                                    {t('common.view')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={workers.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
