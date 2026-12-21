<?php

namespace App\Services;

use App\Models\Occupation;
use App\Models\OccupationAlias;
use App\Models\OccupationCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OccupationCatalogService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(User $actor, array $data): OccupationCategory
    {
        $normalized = OccupationCategory::normalizeName((string) $data['name_en']);

        // withTrashed: the unique index also covers soft-deleted rows (audit finding D1).
        if (OccupationCategory::withTrashed()->where('normalized_key', $normalized)->exists()) {
            throw ValidationException::withMessages([
                'name_en' => __('An occupation category with this name already exists.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $data): OccupationCategory {
            $category = OccupationCategory::create([
                'slug' => $this->uniqueCategorySlug((string) ($data['slug'] ?? $data['name_en'])),
                'name_en' => trim((string) $data['name_en']),
                'name_ur' => $this->nullableTrim($data['name_ur'] ?? null),
                'name_ps' => $this->nullableTrim($data['name_ps'] ?? null),
                'description_en' => $this->nullableTrim($data['description_en'] ?? null),
                'description_ur' => $this->nullableTrim($data['description_ur'] ?? null),
                'description_ps' => $this->nullableTrim($data['description_ps'] ?? null),
                'icon' => $this->nullableTrim($data['icon'] ?? null),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogger->record(
                $actor,
                'occupation_category.created',
                OccupationCategory::class,
                $category->id,
                null,
                $category->only(['slug', 'name_en', 'name_ur', 'name_ps', 'is_active', 'sort_order']),
            );

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(User $actor, OccupationCategory $category, array $data): OccupationCategory
    {
        $normalized = OccupationCategory::normalizeName((string) $data['name_en']);

        if (
            OccupationCategory::withTrashed()
                ->where('normalized_key', $normalized)
                ->where('id', '!=', $category->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'name_en' => __('An occupation category with this name already exists.'),
            ]);
        }

        $before = $category->only(['slug', 'name_en', 'name_ur', 'name_ps', 'is_active', 'sort_order']);

        return DB::transaction(function () use ($actor, $category, $data, $before): OccupationCategory {
            $category->update([
                'slug' => $this->uniqueCategorySlug((string) ($data['slug'] ?? $data['name_en']), $category->id),
                'name_en' => trim((string) $data['name_en']),
                // Phase 11 — preserve existing Urdu/Pashto names when the
                // caller did not send the field at all (B1 wipe: the
                // descriptions already had this guard, the names did not).
                'name_ur' => array_key_exists('name_ur', $data) ? $this->nullableTrim($data['name_ur'] ?? null) : $category->name_ur,
                'name_ps' => array_key_exists('name_ps', $data) ? $this->nullableTrim($data['name_ps'] ?? null) : $category->name_ps,
                // Preserve existing descriptions when the caller did not send
                // the field at all (audit finding B1: same wipe as occupations
                // had — updateOccupation was fixed, updateCategory was not).
                'description_en' => array_key_exists('description_en', $data) ? $this->nullableTrim($data['description_en']) : $category->description_en,
                'description_ur' => array_key_exists('description_ur', $data) ? $this->nullableTrim($data['description_ur']) : $category->description_ur,
                'description_ps' => array_key_exists('description_ps', $data) ? $this->nullableTrim($data['description_ps']) : $category->description_ps,
                'icon' => $this->nullableTrim($data['icon'] ?? null),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? $category->is_active),
            ]);

            $this->auditLogger->record(
                $actor,
                'occupation_category.updated',
                OccupationCategory::class,
                $category->id,
                $before,
                $category->only(['slug', 'name_en', 'name_ur', 'name_ps', 'is_active', 'sort_order']),
            );

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $aliases
     */
    public function createOccupation(User $actor, array $data, array $aliases = []): Occupation
    {
        $normalized = Occupation::normalizeName((string) $data['name_en']);

        if (Occupation::withTrashed()->where('normalized_key', $normalized)->exists()) {
            throw ValidationException::withMessages([
                'name_en' => __('An occupation with this name already exists.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $data, $aliases): Occupation {
            $occupation = Occupation::create([
                'category_id' => (int) $data['category_id'],
                'slug' => $this->uniqueOccupationSlug((string) ($data['slug'] ?? $data['name_en'])),
                'name_en' => trim((string) $data['name_en']),
                'name_ur' => $this->nullableTrim($data['name_ur'] ?? null),
                'name_ps' => $this->nullableTrim($data['name_ps'] ?? null),
                'description_en' => $this->nullableTrim($data['description_en'] ?? null),
                'description_ur' => $this->nullableTrim($data['description_ur'] ?? null),
                'description_ps' => $this->nullableTrim($data['description_ps'] ?? null),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncAliases($occupation, $aliases);

            $this->auditLogger->record(
                $actor,
                'occupation.created',
                Occupation::class,
                $occupation->id,
                null,
                $occupation->only(['category_id', 'slug', 'name_en', 'name_ur', 'is_featured', 'is_active']),
            );

            return $occupation->load(['category', 'aliases']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $aliases
     */
    public function updateOccupation(User $actor, Occupation $occupation, array $data, array $aliases = []): Occupation
    {
        $normalized = Occupation::normalizeName((string) $data['name_en']);

        if (
            Occupation::withTrashed()
                ->where('normalized_key', $normalized)
                ->where('id', '!=', $occupation->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'name_en' => __('An occupation with this name already exists.'),
            ]);
        }

        $before = $occupation->only(['category_id', 'slug', 'name_en', 'name_ur', 'is_featured', 'is_active', 'sort_order']);

        return DB::transaction(function () use ($actor, $occupation, $data, $aliases, $before): Occupation {
            $occupation->update([
                'category_id' => (int) $data['category_id'],
                'slug' => $this->uniqueOccupationSlug((string) ($data['slug'] ?? $data['name_en']), $occupation->id),
                'name_en' => trim((string) $data['name_en']),
                // Phase 11 — preserve existing Urdu/Pashto names when the
                // caller did not send the field at all (B1 wipe: the
                // descriptions already had this guard, the names did not).
                'name_ur' => array_key_exists('name_ur', $data) ? $this->nullableTrim($data['name_ur'] ?? null) : $occupation->name_ur,
                'name_ps' => array_key_exists('name_ps', $data) ? $this->nullableTrim($data['name_ps'] ?? null) : $occupation->name_ps,
                // Preserve existing descriptions when the caller did not send the
                // field at all (audit finding B1: the admin form omitted ur/ps).
                'description_en' => array_key_exists('description_en', $data) ? $this->nullableTrim($data['description_en']) : $occupation->description_en,
                'description_ur' => array_key_exists('description_ur', $data) ? $this->nullableTrim($data['description_ur']) : $occupation->description_ur,
                'description_ps' => array_key_exists('description_ps', $data) ? $this->nullableTrim($data['description_ps']) : $occupation->description_ps,
                'is_featured' => (bool) ($data['is_featured'] ?? $occupation->is_featured),
                'is_active' => (bool) ($data['is_active'] ?? $occupation->is_active),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncAliases($occupation, $aliases);

            $this->auditLogger->record(
                $actor,
                'occupation.updated',
                Occupation::class,
                $occupation->id,
                $before,
                $occupation->only(['category_id', 'slug', 'name_en', 'name_ur', 'is_featured', 'is_active', 'sort_order']),
            );

            return $occupation->load(['category', 'aliases']);
        });
    }

    /**
     * @param  list<string>  $aliases
     */
    private function syncAliases(Occupation $occupation, array $aliases): void
    {
        $occupation->aliases()->delete();

        $seen = [];
        foreach ($aliases as $rawAlias) {
            $trimmed = trim((string) $rawAlias);
            if ($trimmed === '') {
                continue;
            }

            $normalized = OccupationAlias::normalizeAlias($trimmed);
            if (isset($seen[$normalized])) {
                continue;
            }

            $seen[$normalized] = true;
            $occupation->aliases()->create([
                'alias_name' => $trimmed,
                'normalized_alias' => $normalized,
                'locale' => 'en',
            ]);
        }
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function uniqueCategorySlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            OccupationCategory::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function uniqueOccupationSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'occupation';
        $slug = $base;
        $counter = 2;

        while (
            Occupation::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
