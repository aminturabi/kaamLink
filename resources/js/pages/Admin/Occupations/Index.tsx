import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Power, Star, Trash2 } from 'lucide-react';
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
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed, type Paginated } from '@/types';

interface CategoryOption extends LocalizedNamed {
    id: number;
}

interface OccupationRow extends LocalizedNamed {
    id: number;
    category_id: number;
    category: CategoryOption | null;
    slug: string;
    description_en: string | null;
    description_ur: string | null;
    description_ps: string | null;
    is_featured: boolean;
    is_active: boolean;
    sort_order: number;
    workers_count: number;
    aliases: string[];
}

export default function OccupationsIndex({
    occupations,
    categories,
    filters,
}: {
    occupations: Paginated<OccupationRow>;
    categories: CategoryOption[];
    filters: { search: string; category_id: number | null; status: string; featured: string };
}) {
    const { t, locale, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [categoryId, setCategoryId] = useState(filters.category_id ? String(filters.category_id) : '');
    const [statusFilter, setStatusFilter] = useState(filters.status);
    const [featuredFilter, setFeaturedFilter] = useState(filters.featured);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<OccupationRow | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<OccupationRow | null>(null);

    const form = useForm({
        category_id: categories[0]?.id ? String(categories[0].id) : '',
        slug: '',
        name_en: '',
        name_ur: '',
        name_ps: '',
        description_en: '',
        aliases_text: '',
        sort_order: 0,
        is_featured: false,
        is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.setData({
            category_id: categories[0]?.id ? String(categories[0].id) : '',
            slug: '',
            name_en: '',
            name_ur: '',
            name_ps: '',
            description_en: '',
            aliases_text: '',
            sort_order: 0,
            is_featured: false,
            is_active: true,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (occ: OccupationRow) => {
        setEditing(occ);
        form.setData({
            category_id: String(occ.category_id),
            slug: occ.slug,
            name_en: occ.name_en,
            name_ur: occ.name_ur ?? '',
            name_ps: occ.name_ps ?? '',
            description_en: occ.description_en ?? '',
            aliases_text: occ.aliases.join(', '),
            sort_order: occ.sort_order,
            is_featured: occ.is_featured,
            is_active: occ.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        const aliases = form.data.aliases_text
            .split(',')
            .map((a) => a.trim())
            .filter(Boolean);

        form.transform((data) => ({
            category_id: Number(data.category_id),
            slug: data.slug,
            name_en: data.name_en,
            name_ur: data.name_ur,
            name_ps: data.name_ps,
            description_en: data.description_en,
            sort_order: data.sort_order,
            is_featured: data.is_featured,
            is_active: data.is_active,
            aliases,
        }));

        if (editing) {
            form.put(`/admin/occupations/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/admin/occupations', {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/occupations',
            {
                search,
                category_id: categoryId || undefined,
                status: statusFilter || undefined,
                featured: featuredFilter || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.occupations.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.occupations.title')}</h1>
                        <p className="mt-1 text-sm text-[#64748B]">{t('admin.occupations.subtitle')}</p>
                    </div>
                    <Button type="button" variant="teal" onClick={openCreate} disabled={categories.length === 0}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        {t('admin.occupations.add')}
                    </Button>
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
                                value={categoryId}
                                onChange={(e) => setCategoryId(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.occupations.all_categories')}</option>
                                {categories.map((cat) => (
                                    <option key={cat.id} value={cat.id}>
                                        {localizedName(cat, locale)}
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
                            <select
                                value={featuredFilter}
                                onChange={(e) => setFeaturedFilter(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                <option value="featured">{t('admin.occupations.featured')}</option>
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
                                        setCategoryId('');
                                        setStatusFilter('');
                                        setFeaturedFilter('');
                                        router.get('/admin/occupations');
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
                        {occupations.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('admin.common.name_en')}</th>
                                        <th className="pb-3 text-start">{t('admin.occupations.category')}</th>
                                        <th className="pb-3 text-start">{t('admin.occupations.featured')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.status')}</th>
                                        <th className="pb-3 text-end">{t('admin.common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {occupations.data.map((occ) => (
                                        <tr key={occ.id} className="hover:bg-[#EAF3F8]/40">
                                            <td className="py-3">
                                                <div className="font-semibold text-[#142B45]">
                                                    {localizedName(occ, locale)}
                                                </div>
                                                {occ.aliases.length > 0 && (
                                                    <div className="mt-0.5 text-xs text-[#64748B]">
                                                        {occ.aliases.join(', ')}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="py-3 text-xs text-[#64748B]">
                                                {occ.category ? localizedName(occ.category, locale) : '-'}
                                            </td>
                                            <td className="py-3">
                                                <button
                                                    type="button"
                                                    onClick={() => router.patch(`/admin/occupations/${occ.id}/featured`)}
                                                    className={`rounded-md p-1 ${
                                                        occ.is_featured ? 'text-amber-500' : 'text-[#64748B]/40'
                                                    }`}
                                                    title={t('admin.occupations.featured')}
                                                >
                                                    <Star className="h-4 w-4 fill-current" />
                                                </button>
                                            </td>
                                            <td className="py-3">
                                                <Badge variant={occ.is_active ? 'teal' : 'ice'}>
                                                    {occ.is_active ? t('admin.common.active') : t('admin.common.inactive')}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => router.patch(`/admin/occupations/${occ.id}/toggle`)}
                                                    >
                                                        <Power className="h-4 w-4" />
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(occ)}>
                                                        <Pencil className="h-4 w-4" />
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => setDeleteTarget(occ)}>
                                                        <Trash2 className="h-4 w-4 text-red-600" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={occupations.links} />
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={modalOpen}
                onOpenChange={setModalOpen}
                title={editing ? t('admin.occupations.edit') : t('admin.occupations.add')}
            >
                <form onSubmit={submitForm} className="space-y-4">
                    <div className="space-y-1.5">
                        <Label htmlFor="occ-category">{t('admin.occupations.category')}</Label>
                        <select
                            id="occ-category"
                            required
                            value={form.data.category_id}
                            onChange={(e) => form.setData('category_id', e.target.value)}
                            className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                        >
                            {categories.map((cat) => (
                                <option key={cat.id} value={cat.id}>
                                    {localizedName(cat, locale)}
                                </option>
                            ))}
                        </select>
                        {form.errors.category_id && <p className="text-xs text-red-600">{form.errors.category_id}</p>}
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="occ-name-en">{t('admin.common.name_en')}</Label>
                        <Input
                            id="occ-name-en"
                            required
                            value={form.data.name_en}
                            onChange={(e) => form.setData('name_en', e.target.value)}
                        />
                        {form.errors.name_en && <p className="text-xs text-red-600">{form.errors.name_en}</p>}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="occ-name-ur">{t('admin.common.name_ur')}</Label>
                            <Input
                                id="occ-name-ur"
                                dir="rtl"
                                value={form.data.name_ur}
                                onChange={(e) => form.setData('name_ur', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="occ-name-ps">{t('admin.common.name_ps')}</Label>
                            <Input
                                id="occ-name-ps"
                                dir="rtl"
                                value={form.data.name_ps}
                                onChange={(e) => form.setData('name_ps', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="occ-aliases">{t('admin.occupations.aliases')}</Label>
                        <Input
                            id="occ-aliases"
                            value={form.data.aliases_text}
                            onChange={(e) => form.setData('aliases_text', e.target.value)}
                        />
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="occ-desc-en">{t('admin.common.desc_en')}</Label>
                        <Textarea
                            id="occ-desc-en"
                            value={form.data.description_en}
                            onChange={(e) => form.setData('description_en', e.target.value)}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="occ-slug">{t('admin.common.slug')}</Label>
                            <Input
                                id="occ-slug"
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="occ-sort">{t('admin.common.sort_order')}</Label>
                            <Input
                                id="occ-sort"
                                type="number"
                                min={0}
                                value={form.data.sort_order}
                                onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                            />
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-6">
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.is_featured}
                                onChange={(e) => form.setData('is_featured', e.target.checked)}
                                className="h-4 w-4 rounded border-[#64748B]/40 text-[#16A6A1]"
                            />
                            {t('admin.occupations.featured')}
                        </label>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-[#64748B]/40 text-[#16A6A1]"
                            />
                            {t('admin.common.active')}
                        </label>
                    </div>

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
                onConfirm={() => {
                    if (!deleteTarget) return;
                    router.delete(`/admin/occupations/${deleteTarget.id}`, {
                        onFinish: () => setDeleteTarget(null),
                    });
                }}
            />
        </AdminLayout>
    );
}
