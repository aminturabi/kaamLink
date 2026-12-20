import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import { localizedName, type LocalizedNamed } from '@/types';

interface WorkerDocument {
    id: number;
    document_type: string | null;
    original_name: string | null;
    status: string | null;
    review_notes: string | null;
    created_at: string | null;
}

interface ProfileData {
    id: number;
    display_name: string;
    headline: string | null;
    bio_en: string | null;
    bio_ur: string | null;
    bio_ps: string | null;
    experience_years: number;
    verification_status: string;
    publication_status: string;
    availability_status: string;
    rejection_reason: string | null;
    submitted_at: string | null;
    occupation_ids: number[];
    primary_occupation_id: number | null;
    location_ids: number[];
    primary_location_id: number | null;
    documents: WorkerDocument[];
}

interface NamedOption extends LocalizedNamed {
    id: number;
}

export default function WorkerProfileEdit({
    profile,
    occupations,
    locations,
    documentTypes,
    availabilityStatuses,
}: {
    profile: ProfileData | null;
    occupations: NamedOption[];
    locations: Array<NamedOption & { type: string }>;
    documentTypes: string[];
    availabilityStatuses: string[];
}) {
    const { t, brand } = useTranslation();
    const [docType, setDocType] = useState(documentTypes[0] ?? 'cnic_front');
    const [docFile, setDocFile] = useState<File | null>(null);

    const form = useForm({
        display_name: profile?.display_name ?? '',
        headline: profile?.headline ?? '',
        bio_en: profile?.bio_en ?? '',
        bio_ur: profile?.bio_ur ?? '',
        bio_ps: profile?.bio_ps ?? '',
        experience_years: profile?.experience_years ?? 0,
        availability_status: profile?.availability_status ?? 'available',
        occupation_ids: profile?.occupation_ids ?? ([] as number[]),
        primary_occupation_id: profile?.primary_occupation_id ?? (null as number | null),
        location_ids: profile?.location_ids ?? ([] as number[]),
        primary_location_id: profile?.primary_location_id ?? (null as number | null),
    });

    const toggleId = (field: 'occupation_ids' | 'location_ids', id: number) => {
        const current = form.data[field];
        form.setData(field, current.includes(id) ? current.filter((x) => x !== id) : [...current, id]);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/worker/profile');
    };

    const upload = (e: FormEvent) => {
        e.preventDefault();
        if (!docFile) return;
        router.post(
            '/worker/profile/documents',
            { document_type: docType, document: docFile },
            { forceFormData: true, preserveScroll: true, onSuccess: () => setDocFile(null) },
        );
    };

    return (
        <AppLayout>
            <Head title={`${t('worker.profile.title', 'Worker Profile')} — ${brand.name}`} />

            <div className="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('worker.profile.title', 'Worker Profile')}</h1>
                    {profile && (
                        <div className="mt-2 flex flex-wrap gap-2">
                            <Badge variant={profile.verification_status === 'approved' ? 'teal' : 'ice'}>
                                {profile.verification_status}
                            </Badge>
                            <Badge variant={profile.publication_status === 'published' ? 'teal' : 'ice'}>
                                {profile.publication_status}
                            </Badge>
                        </div>
                    )}
                    {profile?.rejection_reason && (
                        <p className="mt-2 text-sm text-red-700">
                            {t('worker.profile.rejection_reason', 'Rejection reason')}: {profile.rejection_reason}
                        </p>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('worker.profile.details', 'Professional Details')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="display_name">{t('worker.profile.display_name', 'Display Name')}</Label>
                                    <Input
                                        id="display_name"
                                        required
                                        value={form.data.display_name}
                                        onChange={(e) => form.setData('display_name', e.target.value)}
                                    />
                                    {form.errors.display_name && <p className="text-xs text-red-600">{form.errors.display_name}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="headline">{t('worker.profile.headline', 'Professional Title')}</Label>
                                    <Input
                                        id="headline"
                                        value={form.data.headline}
                                        onChange={(e) => form.setData('headline', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="bio_en">{t('admin.common.desc_en')}</Label>
                                <Textarea id="bio_en" value={form.data.bio_en} onChange={(e) => form.setData('bio_en', e.target.value)} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="bio_ur">{t('admin.common.desc_ur')}</Label>
                                    <Textarea id="bio_ur" dir="rtl" value={form.data.bio_ur} onChange={(e) => form.setData('bio_ur', e.target.value)} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="bio_ps">{t('admin.common.desc_ps')}</Label>
                                    <Textarea id="bio_ps" dir="rtl" value={form.data.bio_ps} onChange={(e) => form.setData('bio_ps', e.target.value)} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="experience_years">{t('admin.workers.experience')}</Label>
                                    <Input
                                        id="experience_years"
                                        type="number"
                                        min={0}
                                        max={80}
                                        value={form.data.experience_years}
                                        onChange={(e) => form.setData('experience_years', Number(e.target.value))}
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="availability_status">{t('admin.workers.availability')}</Label>
                                    <select
                                        id="availability_status"
                                        value={form.data.availability_status}
                                        onChange={(e) => form.setData('availability_status', e.target.value)}
                                        className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                    >
                                        {availabilityStatuses.map((s) => (
                                            <option key={s} value={s}>
                                                {s}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label>{t('admin.workers.occupations')}</Label>
                                <div className="flex flex-wrap gap-2">
                                    {occupations.map((occ) => (
                                        <label key={occ.id} className="flex items-center gap-1.5 rounded-lg border border-[#64748B]/25 px-2.5 py-1.5 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={form.data.occupation_ids.includes(occ.id)}
                                                onChange={() => toggleId('occupation_ids', occ.id)}
                                            />
                                            {localizedName(occ, 'en')}
                                        </label>
                                    ))}
                                </div>
                                <select
                                    value={form.data.primary_occupation_id ?? ''}
                                    onChange={(e) => form.setData('primary_occupation_id', e.target.value ? Number(e.target.value) : null)}
                                    className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                >
                                    <option value="">{t('worker.profile.primary_occupation', 'Primary occupation (first selected if empty)')}</option>
                                    {occupations
                                        .filter((o) => form.data.occupation_ids.includes(o.id))
                                        .map((o) => (
                                            <option key={o.id} value={o.id}>
                                                {localizedName(o, 'en')}
                                            </option>
                                        ))}
                                </select>
                            </div>

                            <div className="space-y-1.5">
                                <Label>{t('admin.workers.locations')}</Label>
                                <div className="flex flex-wrap gap-2">
                                    {locations.map((loc) => (
                                        <label key={loc.id} className="flex items-center gap-1.5 rounded-lg border border-[#64748B]/25 px-2.5 py-1.5 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={form.data.location_ids.includes(loc.id)}
                                                onChange={() => toggleId('location_ids', loc.id)}
                                            />
                                            {localizedName(loc, 'en')} ({loc.type})
                                        </label>
                                    ))}
                                </div>
                                <select
                                    value={form.data.primary_location_id ?? ''}
                                    onChange={(e) => form.setData('primary_location_id', e.target.value ? Number(e.target.value) : null)}
                                    className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                >
                                    <option value="">{t('worker.profile.primary_location', 'Primary location (first selected if empty)')}</option>
                                    {locations
                                        .filter((l) => form.data.location_ids.includes(l.id))
                                        .map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {localizedName(l, 'en')}
                                            </option>
                                        ))}
                                </select>
                            </div>

                            <div className="flex flex-wrap justify-end gap-2 pt-2">
                                <Button type="submit" variant="teal" disabled={form.processing}>
                                    {t('admin.common.save')}
                                </Button>
                                {profile && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => router.post('/worker/profile/submit', {}, { preserveScroll: true })}
                                    >
                                        {t('worker.profile.submit_review', 'Submit for Review')}
                                    </Button>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {profile && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('worker.profile.documents', 'Verification Documents')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                {profile.documents.length === 0 ? (
                                    <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                                ) : (
                                    profile.documents.map((doc) => (
                                        <div key={doc.id} className="flex flex-wrap items-center gap-2 text-sm">
                                            <Badge variant="ice">{doc.document_type}</Badge>
                                            <span>{doc.original_name ?? '-'}</span>
                                            <Badge variant={doc.status === 'verified' ? 'teal' : 'ice'}>{doc.status}</Badge>
                                            {doc.status !== 'verified' && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => router.delete(`/worker/profile/documents/${doc.id}`, { preserveScroll: true })}
                                                >
                                                    {t('admin.common.delete')}
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </div>
                            <form onSubmit={upload} className="flex flex-wrap items-end gap-2">
                                <select
                                    value={docType}
                                    onChange={(e) => setDocType(e.target.value)}
                                    className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                >
                                    {documentTypes.map((dt) => (
                                        <option key={dt} value={dt}>
                                            {dt}
                                        </option>
                                    ))}
                                </select>
                                <Input type="file" accept=".jpg,.jpeg,.png,.pdf" onChange={(e) => setDocFile(e.target.files?.[0] ?? null)} />
                                <Button type="submit" variant="teal" disabled={!docFile}>
                                    {t('worker.profile.upload', 'Upload')}
                                </Button>
                            </form>
                            <p className="text-xs text-[#64748B]">
                                {t('worker.profile.documents_private', 'Documents are stored privately and are only visible to authorized administrators.')}
                            </p>
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
