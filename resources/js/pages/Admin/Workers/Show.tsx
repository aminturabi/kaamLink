import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed } from '@/types';

interface WorkerDocument {
    id: number;
    document_type: string | null;
    original_name: string | null;
    mime_type: string | null;
    file_size: number | null;
    status: string | null;
    reviewed_at: string | null;
    review_notes: string | null;
    created_at: string | null;
}

interface WorkerDetail {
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
    review_notes: string | null;
    submitted_at: string | null;
    approved_at: string | null;
    approved_by_name: string | null;
    average_rating: string;
    total_completed_jobs: number;
    account: { name: string; email: string; status: string } | null;
    occupations: Array<LocalizedNamed & { id: number; is_primary: boolean }>;
    locations: Array<LocalizedNamed & { id: number; type: string; is_primary: boolean }>;
    documents: WorkerDocument[];
}

export default function WorkerShow({ worker }: { worker: WorkerDetail }) {
    const { t, locale, brand } = useTranslation();
    const [rejectReason, setRejectReason] = useState('');
    const [suspendNotes, setSuspendNotes] = useState('');
    const [docNotes, setDocNotes] = useState<Record<number, string>>({});

    const patch = (action: string, data: Record<string, string> = {}) => {
        router.patch(`/admin/workers/${worker.id}/${action}`, data, { preserveScroll: true });
    };

    return (
        <AdminLayout>
            <Head title={`${worker.display_name} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{worker.display_name}</h1>
                        {worker.headline && <p className="mt-1 text-sm text-[#64748B]">{worker.headline}</p>}
                        {worker.account && (
                            <p className="mt-1 text-xs text-[#64748B]">
                                {worker.account.name} · {worker.account.email}
                            </p>
                        )}
                    </div>
                    <Link href="/admin/workers" className="text-sm font-medium text-[#16A6A1] hover:underline">
                        {t('admin.common.back', 'Back')}
                    </Link>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('admin.workers.verification', 'Verification')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap gap-2">
                            <Badge variant={worker.verification_status === 'approved' ? 'teal' : 'ice'}>
                                {worker.verification_status}
                            </Badge>
                            <Badge variant={worker.publication_status === 'published' ? 'teal' : 'ice'}>
                                {worker.publication_status}
                            </Badge>
                            <Badge variant="default">{worker.availability_status}</Badge>
                        </div>
                        {worker.rejection_reason && (
                            <p className="text-sm text-red-700">
                                {t('admin.workers.rejection_reason', 'Rejection reason')}: {worker.rejection_reason}
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <Button type="button" variant="teal" size="sm" onClick={() => patch('approve')}>
                                {t('admin.workers.approve', 'Approve')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={worker.verification_status !== 'approved'}
                                onClick={() => patch('publish')}
                            >
                                {t('admin.workers.publish', 'Publish')}
                            </Button>
                            <Button type="button" variant="outline" size="sm" onClick={() => patch('unpublish')}>
                                {t('admin.workers.unpublish', 'Unpublish')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={worker.verification_status !== 'suspended'}
                                onClick={() => patch('reactivate')}
                            >
                                {t('admin.workers.reactivate', 'Reactivate')}
                            </Button>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="flex gap-2">
                                <Input
                                    placeholder={t('admin.workers.rejection_reason', 'Rejection reason')}
                                    value={rejectReason}
                                    onChange={(e) => setRejectReason(e.target.value)}
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={rejectReason.trim() === ''}
                                    onClick={() => patch('reject', { reason: rejectReason })}
                                >
                                    {t('admin.workers.reject', 'Reject')}
                                </Button>
                            </div>
                            <div className="flex gap-2">
                                <Input
                                    placeholder={t('admin.workers.suspend_notes', 'Suspension notes (optional)')}
                                    value={suspendNotes}
                                    onChange={(e) => setSuspendNotes(e.target.value)}
                                />
                                <Button type="button" variant="outline" size="sm" onClick={() => patch('suspend', { notes: suspendNotes })}>
                                    {t('admin.workers.suspend', 'Suspend')}
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('admin.workers.occupations', 'Occupations')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="flex flex-wrap gap-1">
                            {worker.occupations.map((occ) => (
                                <Badge key={occ.id} variant="ice">
                                    {localizedName(occ, locale)}
                                    {occ.is_primary ? ' ★' : ''}
                                </Badge>
                            ))}
                        </div>
                        <div className="mt-3 flex flex-wrap gap-1">
                            {worker.locations.map((loc) => (
                                <Badge key={loc.id} variant="ice">
                                    {localizedName(loc, locale)}
                                    {loc.is_primary ? ' ★' : ''}
                                </Badge>
                            ))}
                        </div>
                        <p className="mt-3 text-xs text-[#64748B]">
                            {t('admin.workers.experience', 'Experience')}: {worker.experience_years} · ★ = primary
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('admin.workers.documents', 'Verification Documents')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {worker.documents.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            worker.documents.map((doc) => (
                                <div key={doc.id} className="flex flex-wrap items-center gap-2 border-b border-[#64748B]/10 pb-3 text-sm">
                                    <Badge variant="ice">{doc.document_type}</Badge>
                                    <span className="text-[#142B45]">{doc.original_name ?? '-'}</span>
                                    <Badge variant={doc.status === 'verified' ? 'teal' : 'ice'}>{doc.status}</Badge>
                                    <a
                                        href={`/admin/workers/${worker.id}/documents/${doc.id}/download`}
                                        className="font-medium text-[#16A6A1] hover:underline"
                                    >
                                        {t('admin.workers.download', 'Download')}
                                    </a>
                                    <Input
                                        className="max-w-xs"
                                        placeholder={t('admin.workers.review_notes', 'Review notes')}
                                        value={docNotes[doc.id] ?? ''}
                                        onChange={(e) => setDocNotes({ ...docNotes, [doc.id]: e.target.value })}
                                    />
                                    <Button
                                        type="button"
                                        variant="teal"
                                        size="sm"
                                        onClick={() =>
                                            router.patch(
                                                `/admin/workers/${worker.id}/documents/${doc.id}/review`,
                                                { status: 'verified', review_notes: docNotes[doc.id] ?? '' },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {t('admin.workers.verify', 'Verify')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.patch(
                                                `/admin/workers/${worker.id}/documents/${doc.id}/review`,
                                                { status: 'rejected', review_notes: docNotes[doc.id] ?? '' },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {t('admin.workers.reject', 'Reject')}
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
