import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

interface Option {
    id: number;
    name: string;
}

interface WorkerOption {
    id: number;
    display_name: string;
    occupations: Option[];
}

interface CreateProps {
    occupations: Option[];
    locations: Option[];
    workers: WorkerOption[];
    timeSlots: string[];
}

export default function RequestsCreate({ occupations, locations, workers, timeSlots }: CreateProps) {
    const { t, brand } = useTranslation();
    const form = useForm({
        occupation_id: '',
        location_id: '',
        preferred_worker_profile_id: '',
        title: '',
        description: '',
        address_summary: '',
        preferred_date: '',
        preferred_time_slot: 'morning',
        attachments: [] as File[],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/requests', { forceFormData: true });
    };

    return (
        <AppLayout>
            <Head title={`${t('requests.create')} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('requests.create')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5" encType="multipart/form-data">
                            <div className="space-y-2">
                                <Label htmlFor="occupation_id">{t('requests.occupation')}</Label>
                                <select
                                    id="occupation_id"
                                    value={form.data.occupation_id}
                                    onChange={(e) => form.setData('occupation_id', e.target.value)}
                                    className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    required
                                >
                                    <option value="">—</option>
                                    {occupations.map((o) => (
                                        <option key={o.id} value={o.id}>
                                            {o.name}
                                        </option>
                                    ))}
                                </select>
                                {form.errors.occupation_id && <p className="text-xs text-red-700">{form.errors.occupation_id}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="location_id">{t('requests.location')}</Label>
                                <select
                                    id="location_id"
                                    value={form.data.location_id}
                                    onChange={(e) => form.setData('location_id', e.target.value)}
                                    className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    required
                                >
                                    <option value="">—</option>
                                    {locations.map((l) => (
                                        <option key={l.id} value={l.id}>
                                            {l.name}
                                        </option>
                                    ))}
                                </select>
                                {form.errors.location_id && <p className="text-xs text-red-700">{form.errors.location_id}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="preferred_worker_profile_id">{t('requests.preferred_worker')}</Label>
                                <select
                                    id="preferred_worker_profile_id"
                                    value={form.data.preferred_worker_profile_id}
                                    onChange={(e) => form.setData('preferred_worker_profile_id', e.target.value)}
                                    className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                >
                                    <option value="">{t('requests.no_preference')}</option>
                                    {workers.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.display_name} ({w.occupations.map((o) => o.name).join(', ')})
                                        </option>
                                    ))}
                                </select>
                                {form.errors.preferred_worker_profile_id && (
                                    <p className="text-xs text-red-700">{form.errors.preferred_worker_profile_id}</p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="title">{t('requests.title_label')}</Label>
                                <Input
                                    id="title"
                                    value={form.data.title}
                                    onChange={(e) => form.setData('title', e.target.value)}
                                    required
                                    maxLength={200}
                                />
                                {form.errors.title && <p className="text-xs text-red-700">{form.errors.title}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="description">{t('requests.description')}</Label>
                                <Textarea
                                    id="description"
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    required
                                    rows={4}
                                />
                                {form.errors.description && <p className="text-xs text-red-700">{form.errors.description}</p>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="address_summary">{t('requests.address')}</Label>
                                <Textarea
                                    id="address_summary"
                                    value={form.data.address_summary}
                                    onChange={(e) => form.setData('address_summary', e.target.value)}
                                    rows={2}
                                />
                                <p className="text-xs text-[#64748B]">{t('requests.address_hint')}</p>
                                {form.errors.address_summary && <p className="text-xs text-red-700">{form.errors.address_summary}</p>}
                            </div>

                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="preferred_date">{t('requests.preferred_date')}</Label>
                                    <Input
                                        id="preferred_date"
                                        type="date"
                                        value={form.data.preferred_date}
                                        onChange={(e) => form.setData('preferred_date', e.target.value)}
                                    />
                                    {form.errors.preferred_date && <p className="text-xs text-red-700">{form.errors.preferred_date}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="preferred_time_slot">{t('requests.time_slot')}</Label>
                                    <select
                                        id="preferred_time_slot"
                                        value={form.data.preferred_time_slot}
                                        onChange={(e) => form.setData('preferred_time_slot', e.target.value)}
                                        className="w-full rounded-lg border border-[#64748B]/30 bg-white px-3 py-2 text-sm"
                                    >
                                        {timeSlots.map((slot) => (
                                            <option key={slot} value={slot}>
                                                {t(`requests.time_${slot}`, slot)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="attachments">{t('requests.attachments')}</Label>
                                <Input
                                    id="attachments"
                                    type="file"
                                    multiple
                                    accept="image/*,.pdf"
                                    onChange={(e) => form.setData('attachments', Array.from(e.target.files ?? []))}
                                />
                                <p className="text-xs text-[#64748B]">{t('requests.attachments_hint')}</p>
                                {form.errors.attachments && <p className="text-xs text-red-700">{form.errors.attachments}</p>}
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button type="submit" disabled={form.processing}>
                                    {t('requests.submit')}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href="/requests">{t('common.back')}</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
