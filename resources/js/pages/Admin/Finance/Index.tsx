import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { CommissionRuleItem, FinanceSummary } from '@/types';

interface Props {
    summary: FinanceSummary;
    rules: CommissionRuleItem[];
    scopes: string[];
    categories: { id: number; name_en: string }[];
    locations: { id: number; name_en: string }[];
}

function money(value: number | string): string {
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

function RuleRow({ rule, categories, locations }: { rule: CommissionRuleItem; categories: Props['categories']; locations: Props['locations'] }) {
    const { t } = useTranslation();
    const [percentage, setPercentage] = useState(rule.percentage);
    const [isActive, setIsActive] = useState(rule.is_active);
    const [from, setFrom] = useState(rule.effective_from ?? '');
    const [to, setTo] = useState(rule.effective_to ?? '');

    const save = (e: FormEvent) => {
        e.preventDefault();
        router.put(`/admin/commission-rules/${rule.id}`, {
            name: rule.name,
            scope: rule.scope,
            occupation_category_id: rule.occupation_category_id ?? undefined,
            location_id: rule.location_id ?? undefined,
            percentage: Number(percentage),
            effective_from: from || undefined,
            effective_to: to || undefined,
            is_active: isActive,
        });
    };

    return (
        <form onSubmit={save} className="flex flex-wrap items-end gap-3 border-b border-[#64748B]/10 py-3 last:border-0">
            <div className="min-w-40 flex-1">
                <p className="font-medium">{rule.name}</p>
                <p className="text-xs text-[#64748B]">
                    {t(`commissions.scope_${rule.scope}`, rule.scope)}
                    {rule.category_name ? ` · ${rule.category_name}` : ''}
                    {rule.location_name ? ` · ${rule.location_name}` : ''}
                </p>
            </div>
            <div className="space-y-1">
                <Label htmlFor={`pct-${rule.id}`}>{t('commissions.percentage')} (%)</Label>
                <Input id={`pct-${rule.id}`} type="number" min="0" max="100" step="0.01" value={percentage} onChange={(e) => setPercentage(e.target.value)} className="w-24" required />
            </div>
            <div className="space-y-1">
                <Label htmlFor={`from-${rule.id}`}>{t('commissions.effective_from')}</Label>
                <Input id={`from-${rule.id}`} type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="w-40" />
            </div>
            <div className="space-y-1">
                <Label htmlFor={`to-${rule.id}`}>{t('commissions.effective_to')}</Label>
                <Input id={`to-${rule.id}`} type="date" value={to} onChange={(e) => setTo(e.target.value)} className="w-40" />
            </div>
            <label className="flex items-center gap-2 text-sm">
                <input type="checkbox" checked={isActive} onChange={(e) => setIsActive(e.target.checked)} />
                {t('commissions.active')}
            </label>
            <Button type="submit" variant="outline" size="sm">
                {t('commissions.update')}
            </Button>
        </form>
    );
}

export default function AdminFinanceIndex({ summary, rules, scopes, categories, locations }: Props) {
    const { t, brand } = useTranslation();
    const [name, setName] = useState('');
    const [scope, setScope] = useState(scopes[0] ?? 'global');
    const [categoryId, setCategoryId] = useState('');
    const [locationId, setLocationId] = useState('');
    const [percentage, setPercentage] = useState('');
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');

    const activeRule = rules.find((r) => r.is_active);

    const create = (e: FormEvent) => {
        e.preventDefault();
        router.post('/admin/commission-rules', {
            name,
            scope,
            occupation_category_id: categoryId ? Number(categoryId) : undefined,
            location_id: locationId ? Number(locationId) : undefined,
            percentage: Number(percentage),
            effective_from: from || undefined,
            effective_to: to || undefined,
            is_active: true,
        });
    };

    return (
        <AdminLayout>
            <Head title={`${t('finance.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('finance.title')}</h1>
                <p className="text-sm text-[#64748B]">{t('finance.subtitle')}</p>

                {!activeRule && (
                    <Card>
                        <CardContent className="pt-6 text-sm text-amber-800">{t('commissions.unset_note')}</CardContent>
                    </Card>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('finance.gross')}</p>
                            <p className="text-xl font-bold">{money(summary.gross_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('finance.commission')}</p>
                            <p className="text-xl font-bold">{money(summary.commission_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('finance.worker_earnings')}</p>
                            <p className="text-xl font-bold">{money(summary.worker_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('finance.owed')}</p>
                            <p className="text-xl font-bold">{money(summary.commission_owed)}</p>
                            <p className="text-xs text-[#64748B]">
                                {t('finance.collected')}: {money(summary.commission_collected)}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('commissions.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {rules.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('commissions.empty')}</p>
                        ) : (
                            rules.map((rule) => <RuleRow key={rule.id} rule={rule} categories={categories} locations={locations} />)
                        )}

                        <form onSubmit={create} className="space-y-3 border-t border-[#64748B]/10 pt-4">
                            <h2 className="font-medium">{t('commissions.create')}</h2>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="rule-name">{t('commissions.name')}</Label>
                                    <Input id="rule-name" value={name} onChange={(e) => setName(e.target.value)} required maxLength={120} />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="rule-percentage">{t('commissions.percentage')} (%)</Label>
                                    <Input id="rule-percentage" type="number" min="0" max="100" step="0.01" value={percentage} onChange={(e) => setPercentage(e.target.value)} required />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="rule-scope">{t('commissions.scope')}</Label>
                                    <select id="rule-scope" value={scope} onChange={(e) => setScope(e.target.value)} className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm">
                                        {scopes.map((s) => (
                                            <option key={s} value={s}>
                                                {t(`commissions.scope_${s}`, s)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                {(scope === 'category' || scope === 'category_location') && (
                                    <div className="space-y-2">
                                        <Label htmlFor="rule-category">{t('commissions.category')}</Label>
                                        <select id="rule-category" value={categoryId} onChange={(e) => setCategoryId(e.target.value)} className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm" required>
                                            <option value="">{t('admin.common.all')}</option>
                                            {categories.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.name_en}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}
                                {(scope === 'location' || scope === 'category_location') && (
                                    <div className="space-y-2">
                                        <Label htmlFor="rule-location">{t('commissions.location')}</Label>
                                        <select id="rule-location" value={locationId} onChange={(e) => setLocationId(e.target.value)} className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm" required>
                                            <option value="">{t('admin.common.all')}</option>
                                            {locations.map((l) => (
                                                <option key={l.id} value={l.id}>
                                                    {l.name_en}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}
                                <div className="space-y-2">
                                    <Label htmlFor="rule-from">{t('commissions.effective_from')}</Label>
                                    <Input id="rule-from" type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="rule-to">{t('commissions.effective_to')}</Label>
                                    <Input id="rule-to" type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                                </div>
                            </div>
                            <Button type="submit">{t('commissions.save')}</Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
