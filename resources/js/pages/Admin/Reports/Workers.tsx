import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

interface WorkerRow {
    id: number;
    display_name: string;
    account_name: string | null;
    occupations: string[];
    locations: string[];
    verification_status: string;
    publication_status: string;
    average_rating: string;
    total_completed_jobs: number;
    created_at: string | null;
}

interface NamedOption {
    id: number;
    name_en: string;
}

export default function WorkersReport({
    rows,
    filters,
    verificationStatuses,
    publicationStatuses,
    categories,
    locations,
}: {
    rows: Paginated<WorkerRow>;
    filters: {
        from: string | null;
        to: string | null;
        verification_status: string;
        publication_status: string;
        category_id: number | null;
        location_id: number | null;
    };
    verificationStatuses: string[];
    publicationStatuses: string[];
    categories: NamedOption[];
    locations: NamedOption[];
}) {
    const { t, brand } = useTranslation();
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [verification, setVerification] = useState(filters.verification_status);
    const [publication, setPublication] = useState(filters.publication_status);
    const [categoryId, setCategoryId] = useState(filters.category_id ? String(filters.category_id) : '');
    const [locationId, setLocationId] = useState(filters.location_id ? String(filters.location_id) : '');

    const queryParams = () => {
        const params = new URLSearchParams();
        if (from) params.set('from', from);
        if (to) params.set('to', to);
        if (verification) params.set('verification_status', verification);
        if (publication) params.set('publication_status', publication);
        if (categoryId) params.set('category_id', categoryId);
        if (locationId) params.set('location_id', locationId);
        return params;
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/reports/workers', Object.fromEntries(queryParams()), { preserveState: true, replace: true });
    };

    const exportHref = `/admin/reports/workers/export?${queryParams().toString()}`;

    return (
        <AdminLayout>
            <Head title={`${t('admin.reports.workers')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.reports.workers')}</h1>
                        <p className="mt-1 text-sm text-[#64748B]">
                            {rows.total} {t('admin.reports.rows')}
                        </p>
                    </div>
                    <Button asChild>
                        <a href={exportHref}>{t('admin.reports.export_csv')}</a>
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                            <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} aria-label={t('admin.reports.from')} />
                            <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} aria-label={t('admin.reports.to')} />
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
                                value={categoryId}
                                onChange={(e) => setCategoryId(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.nav.categories')}</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name_en}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={locationId}
                                onChange={(e) => setLocationId(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.nav.locations')}</option>
                                {locations.map((l) => (
                                    <option key={l.id} value={l.id}>
                                        {l.name_en}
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
                                        setFrom('');
                                        setTo('');
                                        setVerification('');
                                        setPublication('');
                                        setCategoryId('');
                                        setLocationId('');
                                        router.get('/admin/reports/workers');
                                    }}
                                >
                                    {t('admin.common.reset')}
                                </Button>
                            </div>
                        </form>
                        <p className="mt-3 text-xs text-[#64748B]">{t('admin.reports.export_note')}</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="overflow-x-auto pt-6">
                        {rows.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">Worker</th>
                                        <th className="pb-3 text-start">Account</th>
                                        <th className="pb-3 text-start">Occupations</th>
                                        <th className="pb-3 text-start">Locations</th>
                                        <th className="pb-3 text-start">Verification</th>
                                        <th className="pb-3 text-start">Publication</th>
                                        <th className="pb-3 text-start">Rating</th>
                                        <th className="pb-3 text-start">Jobs</th>
                                        <th className="pb-3 text-start">Created</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {rows.data.map((row) => (
                                        <tr key={row.id} className="align-top hover:bg-[#EAF3F8]/40">
                                            <td className="py-3 font-medium text-[#142B45]">{row.display_name}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.account_name ?? '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.occupations.join(', ') || '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.locations.join(', ') || '-'}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.verification_status}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.publication_status}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.average_rating}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.total_completed_jobs}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.created_at ?? '-'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={rows.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
