import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { ComplaintItem } from '@/types';

interface Props {
    complaint: ComplaintItem;
    statuses: string[];
}

export default function AdminComplaintsShow({ complaint, statuses }: Props) {
    const { t, brand } = useTranslation();
    const [status, setStatus] = useState(complaint.status);
    const [adminNotes, setAdminNotes] = useState(complaint.admin_notes ?? '');

    const update = (e: FormEvent) => {
        e.preventDefault();
        router.patch(`/admin/complaints/${complaint.id}`, { status, admin_notes: adminNotes || undefined });
    };

    const isTerminal = ['resolved', 'rejected'].includes(complaint.status);

    return (
        <AdminLayout>
            <Head title={`${complaint.booking_number} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">
                    {complaint.booking_number} · {t(`complaints.${complaint.status}`, complaint.status)}
                </h1>

                <Card>
                    <CardHeader>
                        <CardTitle>{t(`complaints.categories.${complaint.category}`, complaint.category)}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <p>
                            <span className="font-semibold">{t('complaints.description')}: </span>
                            {complaint.description}
                        </p>
                        <p>
                            <span className="font-semibold">{t('complaints.status')}: </span>
                            {t(`complaints.${complaint.status}`, complaint.status)}
                        </p>
                        {complaint.admin_notes && (
                            <p>
                                <span className="font-semibold">{t('complaints.admin_notes')}: </span>
                                {complaint.admin_notes}
                            </p>
                        )}
                        <p className="text-xs text-[#64748B]">
                            {complaint.filed_by_name} · {complaint.created_at}
                        </p>
                    </CardContent>
                </Card>

                {!isTerminal && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.complaints.update')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={update} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="complaint-status">{t('complaints.status')}</Label>
                                    <select
                                        id="complaint-status"
                                        value={status}
                                        onChange={(e) => setStatus(e.target.value)}
                                        className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    >
                                        {statuses.map((value) => (
                                            <option key={value} value={value}>
                                                {t(`complaints.${value}`, value)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="admin-notes">{t('complaints.admin_notes')}</Label>
                                    <Textarea
                                        id="admin-notes"
                                        value={adminNotes}
                                        onChange={(e) => setAdminNotes(e.target.value)}
                                        rows={3}
                                    />
                                </div>
                                <Button type="submit">{t('admin.complaints.update')}</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Button asChild variant="outline">
                    <Link href="/admin/complaints">{t('common.back')}</Link>
                </Button>
            </div>
        </AdminLayout>
    );
}
