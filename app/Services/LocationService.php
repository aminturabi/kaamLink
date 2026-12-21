<?php

namespace App\Services;

use App\Enums\LocationType;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Location
    {
        $type = LocationType::from((string) $data['type']);
        $parent = ! empty($data['parent_id']) ? Location::findOrFail((int) $data['parent_id']) : null;

        $this->assertValidHierarchy($type, $parent);
        $this->assertNoDuplicateSibling((string) $data['name_en'], $parent?->id);

        return DB::transaction(function () use ($actor, $data, $type, $parent): Location {
            $location = Location::create([
                'parent_id' => $parent?->id,
                'type' => $type,
                'slug' => $this->generateUniqueSlug((string) ($data['slug'] ?? $data['name_en'])),
                'name_en' => trim((string) $data['name_en']),
                'name_ur' => isset($data['name_ur']) && trim((string) $data['name_ur']) !== '' ? trim((string) $data['name_ur']) : null,
                'name_ps' => isset($data['name_ps']) && trim((string) $data['name_ps']) !== '' ? trim((string) $data['name_ps']) : null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogger->record(
                $actor,
                'location.created',
                Location::class,
                $location->id,
                null,
                $location->only(['parent_id', 'type', 'slug', 'name_en', 'name_ur', 'name_ps', 'is_active']),
            );

            return $location;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Location $location, array $data): Location
    {
        $type = LocationType::from((string) $data['type']);
        $parentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId === $location->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('A location cannot be its own parent.'),
            ]);
        }

        $parent = $parentId !== null ? Location::findOrFail($parentId) : null;

        if ($parent !== null && $this->isDescendant($location, $parent)) {
            throw ValidationException::withMessages([
                'parent_id' => __('Cannot assign a descendant location as parent.'),
            ]);
        }

        $this->assertValidHierarchy($type, $parent);
        $this->assertNoDuplicateSibling((string) $data['name_en'], $parent?->id, $location->id);

        foreach ($location->children()->get() as $child) {
            if (! $child->type->canBeChildOf($type)) {
                throw ValidationException::withMessages([
                    'type' => __('Updated location type conflicts with existing child locations.'),
                ]);
            }
        }

        $before = $location->only(['parent_id', 'type', 'slug', 'name_en', 'name_ur', 'name_ps', 'sort_order', 'is_active']);

        return DB::transaction(function () use ($actor, $location, $data, $type, $parent, $before): Location {
            $location->update([
                'parent_id' => $parent?->id,
                'type' => $type,
                'slug' => $this->generateUniqueSlug((string) ($data['slug'] ?? $data['name_en']), $location->id),
                'name_en' => trim((string) $data['name_en']),
                // Phase 11 — preserve existing Urdu/Pashto names when the
                // caller did not send the field at all (same B1 wipe the
                // occupation/category updates had: an absent key must not
                // silently null a stored translation). An explicitly sent
                // empty value still clears the name.
                'name_ur' => array_key_exists('name_ur', $data) ? (isset($data['name_ur']) && trim((string) $data['name_ur']) !== '' ? trim((string) $data['name_ur']) : null) : $location->name_ur,
                'name_ps' => array_key_exists('name_ps', $data) ? (isset($data['name_ps']) && trim((string) $data['name_ps']) !== '' ? trim((string) $data['name_ps']) : null) : $location->name_ps,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? $location->is_active),
            ]);

            $this->auditLogger->record(
                $actor,
                'location.updated',
                Location::class,
                $location->id,
                $before,
                $location->only(['parent_id', 'type', 'slug', 'name_en', 'name_ur', 'name_ps', 'sort_order', 'is_active']),
            );

            return $location;
        });
    }

    public function delete(User $actor, Location $location): void
    {
        if ($location->children()->exists()) {
            throw ValidationException::withMessages([
                'location' => __('Cannot delete a location that still has child locations.'),
            ]);
        }

        if ($location->workers()->exists()) {
            throw ValidationException::withMessages([
                'location' => __('Cannot delete a location assigned to workers. Deactivate it instead.'),
            ]);
        }

        $before = $location->only(['id', 'parent_id', 'type', 'slug', 'name_en', 'is_active']);

        DB::transaction(function () use ($actor, $location, $before): void {
            $location->delete();

            $this->auditLogger->record(
                $actor,
                'location.deleted',
                Location::class,
                $location->id,
                $before,
                null,
            );
        });
    }

    private function assertValidHierarchy(LocationType $type, ?Location $parent): void
    {
        if (! $type->canBeChildOf($parent?->type)) {
            throw ValidationException::withMessages([
                'parent_id' => __('Invalid parent-child location hierarchy.'),
            ]);
        }
    }

    private function assertNoDuplicateSibling(string $nameEn, ?int $parentId, ?int $ignoreId = null): void
    {
        $normalized = Location::normalizeName($nameEn);
        $parentKey = $parentId ?? 0;

        // withTrashed: the (parent_key, normalized_key) unique index also covers
        // soft-deleted rows, so they must count as duplicates here (audit finding D1).
        $exists = Location::withTrashed()
            ->where('parent_key', $parentKey)
            ->where('normalized_key', $normalized)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name_en' => __('A location with this name already exists at this hierarchy level.'),
            ]);
        }
    }

    private function isDescendant(Location $ancestor, Location $candidate): bool
    {
        $current = $candidate;
        $visited = [];

        while ($current !== null && ! in_array($current->id, $visited, true)) {
            if ($current->id === $ancestor->id) {
                return true;
            }
            $visited[] = $current->id;
            $current = $current->parent;
        }

        return false;
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'location';
        $slug = $base;
        $counter = 2;

        while (
            Location::withTrashed()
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
