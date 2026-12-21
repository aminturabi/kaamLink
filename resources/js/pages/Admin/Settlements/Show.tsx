import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { SettlementListItem } from '@/types';

interface Props {
    settlement: SettlementListItem;
}

function money(value: string | number): string {
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

export default function AdminSettlementShow({ settlement }: Props) {
    const { t, brand } = useTranslation();
    const [amount, setAmount] = useState('');
    const [reference, setReference] = useState('');

    const submitPayment = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            `/admin/settlements/${settlement.id}/payments`,
            { amount: Number(amount), reference: reference || undefined },
            {
                onSuccess: () => {
                    setAmount('');
                    setReference('');
                },
            },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${settlement.settlement_number} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{settlement.settlement_number}</h1>
                <p className="text-sm text-[#64748B]">
                    {settlement.worker_name} · {t(`settlements.${settlement.status}`, settlement.status)}
                </p>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('settlements.total')}</p>
                            <p className="text-xl font-bold">{money(settlement.total_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('settlements.paid_amount')}</p>
                            <p className="text-xl font-bold">{money(settlement.paid_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('settlements.remaining')}</p>
                            <p className="text-xl font-bold">{money(settlement.remaining_amount)}</p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('settlements.select_entries')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul className="space-y-2 text-sm">
                            {settlement.items.map((item) => (
                                <li key={item.id} className="flex justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                    <span>{item.booking_number}</span>
                                    <span className="font-medium">{money(item.amount_applied)}</span>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('settlements.record_payment')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {settlement.payments.length > 0 && (
                            <ul className="space-y-2 text-sm">
                                {settlement.payments.map((p) => (
                                    <li key={p.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <span>
                                            {money(p.amount)}
                                            {p.reference ? ` · ${p.reference}` : ''}
                                            {p.collected_by_name ? ` (${p.collected_by_name})` : ''}
                                        </span>
                                        <span className="text-xs text-[#64748B]">{p.received_at}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {settlement.status !== 'paid' && (
                            <form onSubmit={submitPayment} className="space-y-3">
                                <div className="space-y-2">
                                    <Label htmlFor="receipt-amount">{t('settlements.amount')}</Label>
                                    <Input id="receipt-amount" type="number" min="0.01" step="0.01" max={settlement.remaining_amount} value={amount} onChange={(e) => setAmount(e.target.value)} required />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="receipt-reference">{t('settlements.reference')}</Label>
                                    <Input id="receipt-reference" value={reference} onChange={(e) => setReference(e.target.value)} maxLength={120} />
                                </div>
                                <Button type="submit">{t('settlements.record_payment')}</Button>
                            </form>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
