import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Pagination } from '@/components/Pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed, type Paginated } from '@/types';

interface HierarchyNode extends LocalizedNamed {
    id: number;
    type: string;
}

interface LocationRow extends LocalizedNamed {
    id: number;
    parent_id: number | null;
    type: string;
    slug: string;
    sort_order: number;
    is_active: boolean;
    children_count: number;
    workers_count: number;
    hierarchy_path: HierarchyNode[];
}

interface ParentOption extends LocalizedNamed {
    id: number;
    type: string;
}

export default function LocationsIndex({
    locations,
    parentOptions,
    locationTypes,
    filters,
}: {
    locations: Paginated<LocationRow>;
    parentOptions: ParentOption[];
    locationTypes: string[];
    filters: { search: string; type: string; status: string; parent_id: number | null };
}) {
    const { t, locale, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [typeFilter, setTypeFilter] = useState(filters.type);
    const [statusFilter, setStatusFilter] = useState(filters.status);

    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<LocationRow | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<LocationRow | null>(null);

    const form = useForm({
        parent_id: '' as string | number,
        type: 'province',
        slug: '',
        name_en: '',
        name_ur: '',
        name_ps: '',
        sort_order: 0,
        is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (loc: LocationRow) => {
        setEditing(loc);
        form.setData({
            parent_id: loc.parent_id ?? '',
            type: loc.type,
            slug: loc.slug,
            name_en: loc.name_en,
            name_ur: loc.name_ur ?? '',
            name_ps: loc.name_ps ?? '',
            sort_order: loc.sort_order,
            is_active: loc.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            parent_id: form.data.parent_id === '' ? null : Number(form.data.parent_id),
        };
        form.transform(() => payload);

        if (editing) {
            form.put(`/admin/locations/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/admin/locations', {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/locations',
            { search, type: typeFilter, status: statusFilter },
            { preserveState: true, replace: true },
        );
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/locations/${deleteTarget.id}`, {
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.locations.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.locations.title')}</h1>
                        <p className="mt-1 text-sm text-[#64748B]">{t('admin.locations.subtitle')}</p>
                    </div>
                    <Button type="button" variant="teal" onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        {t('admin.locations.add')}
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-4">
                            <Input
                                placeholder={t('admin.common.search')}
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            <select
                                value={typeFilter}
                                onChange={(e) => setTypeFilter(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                {locationTypes.map((lt) => (
                                    <option key={lt} value={lt}>
                                        {lt}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={statusFilter}
                                onChange={(e) => setStatusFilter(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                <option value="active">{t('admin.common.active')}</option>
                                <option value="inactive">{t('admin.common.inactive')}</option>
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
                                        setTypeFilter('');
                                        setStatusFilter('');
                                        router.get('/admin/locations');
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
                        {locations.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('admin.locations.hierarchy')}</th>
                                        <th className="pb-3 text-start">{t('admin.locations.type')}</th>
                                        <th className="pb-3 text-start">{t('admin.locations.children_workers')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.status')}</th>
                                        <th className="pb-3 text-end">{t('admin.common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {locations.data.map((loc) => (
                                        <tr key={loc.id} className="hover:bg-[#EAF3F8]/40">
                                            <td className="py-3">
                                                <div className="font-semibold text-[#142B45]">
                                                    {localizedName(loc, locale)}
                                                </div>
                                                <div className="mt-0.5 text-xs text-[#64748B]">
                                                    {loc.hierarchy_path
                                                        .map((node) => localizedName(node, locale))
                                                        .join(' › ')}
                                                </div>
                                            </td>
                                            <td className="py-3">
                                                <Badge variant="ice">{loc.type}</Badge>
                                            </td>
                                            <td className="py-3 text-xs text-[#64748B]">
                                                {loc.children_count} / {loc.workers_count}
                                            </td>
                                            <td className="py-3">
                                                <Badge variant={loc.is_active ? 'teal' : 'ice'}>
                                                    {loc.is_active ? t('admin.common.active') : t('admin.common.inactive')}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => router.patch(`/admin/locations/${loc.id}/toggle`)}
                                                        title={t('admin.common.status')}
                                                    >
                                                        <Power className="h-4 w-4" />
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(loc)}>
                                                        <Pencil className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => setDeleteTarget(loc)}
                                                    >
                                                        <Trash2 className="h-4 w-4 text-red-600" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={locations.links} />
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={modalOpen}
                onOpenChange={setModalOpen}
                title={editing ? t('admin.locations.edit') : t('admin.locations.add')}
            >
                <form onSubmit={submitForm} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="loc-type">{t('admin.locations.type')}</Label>
                            <select
                                id="loc-type"
                                value={form.data.type}
                                onChange={(e) => form.setData('type', e.target.value)}
                                className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                {locationTypes.map((lt) => (
                                    <option key={lt} value={lt}>
                                        {lt}
                                    </option>
                                ))}
                            </select>
                            {form.errors.type && <p className="text-xs text-red-600">{form.errors.type}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="loc-parent">{t('admin.locations.parent')}</Label>
                            <select
                                id="loc-parent"
                                value={form.data.parent_id}
                                onChange={(e) => form.setData('parent_id', e.target.value)}
                                className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.locations.no_parent')}</option>
                                {parentOptions
                                    .filter((p) => !editing || p.id !== editing.id)
                                    .map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {localizedName(p, locale)} ({p.type})
                                        </option>
                                    ))}
                            </select>
                            {form.errors.parent_id && <p className="text-xs text-red-600">{form.errors.parent_id}</p>}
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="loc-name-en">{t('admin.common.name_en')}</Label>
                        <Input
                            id="loc-name-en"
                            required
                            value={form.data.name_en}
                            onChange={(e) => form.setData('name_en', e.target.value)}
                        />
                        {form.errors.name_en && <p className="text-xs text-red-600">{form.errors.name_en}</p>}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="loc-name-ur">{t('admin.common.name_ur')}</Label>
                            <Input
                                id="loc-name-ur"
                                dir="rtl"
                                value={form.data.name_ur}
                                onChange={(e) => form.setData('name_ur', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="loc-name-ps">{t('admin.common.name_ps')}</Label>
                            <Input
                                id="loc-name-ps"
                                dir="rtl"
                                value={form.data.name_ps}
                                onChange={(e) => form.setData('name_ps', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="loc-slug">{t('admin.common.slug')}</Label>
                            <Input
                                id="loc-slug"
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="loc-sort">{t('admin.common.sort_order')}</Label>
                            <Input
                                id="loc-sort"
                                type="number"
                                min={0}
                                value={form.data.sort_order}
                                onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                            />
                        </div>
                    </div>

                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-[#64748B]/40 text-[#16A6A1]"
                        />
                        {t('admin.common.active')}
                    </label>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                            {t('admin.common.cancel')}
                        </Button>
                        <Button type="submit" variant="teal" disabled={form.processing}>
                            {t('admin.common.save')}
                        </Button>
                    </div>
                </form>
            </Dialog>

            <ConfirmDialog
                open={deleteTarget !== null}
                onOpenChange={(open) => !open && setDeleteTarget(null)}
                onConfirm={confirmDelete}
            />
        </AdminLayout>
    );
}
