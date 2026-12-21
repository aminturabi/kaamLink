import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { CommissionEntryItem } from '@/types';

interface Props {
    worker: { id: number; display_name: string };
    entries: CommissionEntryItem[];
}

function money(value: string | number): string {
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

export default function AdminSettlementCreate({ worker, entries }: Props) {
    const { t, brand } = useTranslation();
    const [selected, setSelected] = useState<number[]>(entries.map((e) => e.id));
    const [reference, setReference] = useState('');
    const [notes, setNotes] = useState('');

    const toggle = (id: number) => {
        setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    };

    const total = entries.filter((e) => selected.includes(e.id)).reduce((sum, e) => sum + e.outstanding_amount, 0);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.post('/admin/settlements', {
            worker_profile_id: worker.id,
            transaction_ids: selected,
            reference: reference || undefined,
            notes: notes || undefined,
        });
    };

    return (
        <AdminLayout>
            <Head title={`${t('settlements.create')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">
                    {t('settlements.create')} — {worker.display_name}
                </h1>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('settlements.select_entries')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {entries.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('settlements.empty')}</p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                <ul className="space-y-2">
                                    {entries.map((entry) => (
                                        <li key={entry.id} className="flex items-center gap-3 border-b border-[#64748B]/10 pb-2 text-sm">
                                            <input type="checkbox" checked={selected.includes(entry.id)} onChange={() => toggle(entry.id)} aria-label={entry.booking_number ?? String(entry.id)} />
                                            <span className="flex-1">
                                                {entry.booking_number} · {t('finance.commission')} {money(entry.commission_amount)}
                                            </span>
                                            <span className="font-medium">{money(entry.outstanding_amount)}</span>
                                        </li>
                                    ))}
                                </ul>
                                <p className="text-sm">
                                    {t('settlements.total')}: <strong>{money(total)}</strong>
                                </p>
                                <div className="space-y-2">
                                    <Label htmlFor="settlement-reference">{t('settlements.reference')}</Label>
                                    <Input id="settlement-reference" value={reference} onChange={(e) => setReference(e.target.value)} maxLength={120} />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="settlement-notes">{t('settlements.notes')}</Label>
                                    <Textarea id="settlement-notes" value={notes} onChange={(e) => setNotes(e.target.value)} rows={3} maxLength={1000} />
                                </div>
                                <Button type="submit" disabled={selected.length === 0}>
                                    {t('settlements.create')}
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
