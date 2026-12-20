<?php

namespace App\Services;

use App\Enums\WorkerAvailabilityStatus;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared query logic for the public website (Phase 4).
 *
 * Every query starts from the published scope: only workers whose
 * verification_status is approved, publication_status is published, and
 * whose user account is active are ever visible. No method in this class
 * returns phone numbers, emails, addresses, or verification documents —
 * callers must project through WorkerProfile::toPublicArray().
 */
class WorkerDirectoryService
{
    /**
     * Base public query: published workers only, with the relations the
     * public DTO needs (avoids N+1 when mapping toPublicArray()).
     */
    public function publishedQuery(): Builder
    {
        return WorkerProfile::published()
            ->with([
                // is_active must be selected: toPublicArray() filters out
                // inactive occupations/locations, and a constrained eager
                // load without it leaves is_active null (falsy) for all.
                'occupations:id,name_en,name_ur,name_ps,is_active',
                'locations:id,type,name_en,name_ur,name_ps,is_active',
            ]);
    }

    /**
     * Apply the public directory filters. $filters is the validated request
     * input; unknown or invalid values are ignored (never trusted blindly).
     *
     * Supported keys: q, category, occupation, location_id, province_id,
     * district_id, city_id, locality_id, availability, min_rating,
     * min_experience, verified.
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('display_name', 'like', "%{$search}%")
                    ->orWhere('headline', 'like', "%{$search}%")
                    ->orWhere('bio_en', 'like', "%{$search}%")
                    ->orWhere('bio_ur', 'like', "%{$search}%")
                    ->orWhere('bio_ps', 'like', "%{$search}%")
                    ->orWhereHas('occupations', function (Builder $occ) use ($search) {
                        $occ->where('name_en', 'like', "%{$search}%")
                            ->orWhere('name_ur', 'like', "%{$search}%")
                            ->orWhere('name_ps', 'like', "%{$search}%")
                            ->orWhereHas('aliases', function (Builder $alias) use ($search) {
                                $alias->where('alias_name', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas('occupations.category', function (Builder $cat) use ($search) {
                        $cat->where('name_en', 'like', "%{$search}%")
                            ->orWhere('name_ur', 'like', "%{$search}%")
                            ->orWhere('name_ps', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['category'])) {
            $category = $this->resolveCategory($filters['category']);
            if ($category === null) {
                // Unknown category slug/id: no worker can match it.
                return $query->whereRaw('1 = 0');
            }
            $query->whereHas('occupations', fn (Builder $occ) => $occ->where('category_id', $category->id));
        }

        if (! empty($filters['occupation'])) {
            $occupation = $this->resolveOccupation($filters['occupation']);
            if ($occupation === null) {
                return $query->whereRaw('1 = 0');
            }
            $query->whereHas('occupations', fn (Builder $occ) => $occ->where('occupations.id', $occupation->id));
        }

        // Location filters: a selected area matches workers in that area or
        // any area below it in the hierarchy (province -> district -> city).
        $locationIds = $this->resolveLocationFilterIds($filters);
        if ($locationIds !== null) {
            if ($locationIds === []) {
                return $query->whereRaw('1 = 0');
            }
            $query->whereHas('locations', fn (Builder $loc) => $loc->whereIn('locations.id', $locationIds));
        }

        $availability = (string) ($filters['availability'] ?? '');
        if (in_array($availability, WorkerAvailabilityStatus::values(), true)) {
            $query->where('availability_status', $availability);
        }

        $minRating = $filters['min_rating'] ?? null;
        if (is_numeric($minRating) && (float) $minRating > 0) {
            $query->where('average_rating', '>=', min((float) $minRating, 5));
        }

        $minExperience = $filters['min_experience'] ?? null;
        if (is_numeric($minExperience) && (int) $minExperience > 0) {
            $query->where('experience_years', '>=', (int) $minExperience);
        }

        // Only approved workers are ever public; any other requested
        // verified value matches nothing.
        if (isset($filters['verified']) && $filters['verified'] !== '' && ! in_array($filters['verified'], ['approved', 'verified'], true)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * Count published workers in one occupation category.
     */
    public function countPublishedInCategory(int $categoryId): int
    {
        return $this->publishedQuery()
            ->whereHas('occupations', fn (Builder $occ) => $occ->where('category_id', $categoryId))
            ->count();
    }

    /**
     * Count published workers with one occupation.
     */
    public function countPublishedInOccupation(int $occupationId): int
    {
        return $this->publishedQuery()
            ->whereHas('occupations', fn (Builder $occ) => $occ->where('occupations.id', $occupationId))
            ->count();
    }

    /**
     * Count published workers serving one location (or its descendants).
     */
    public function countPublishedInLocation(int $locationId): int
    {
        $ids = $this->descendantLocationIds($locationId);

        return $this->publishedQuery()
            ->whereHas('locations', fn (Builder $loc) => $loc->whereIn('locations.id', $ids))
            ->count();
    }

    /**
     * Resolve a category reference (numeric id or slug) to the active
     * category, or null when it does not exist / is inactive.
     */
    public function resolveCategory(mixed $value): ?OccupationCategory
    {
        if ($value === null || $value === '') {
            return null;
        }

        $query = OccupationCategory::where('is_active', true);

        return is_numeric($value)
            ? $query->where('id', (int) $value)->first()
            : $query->where('slug', (string) $value)->first();
    }

    /**
     * Resolve an occupation reference (numeric id or slug) to the active
     * occupation, or null when it does not exist / is inactive.
     */
    public function resolveOccupation(mixed $value): ?Occupation
    {
        if ($value === null || $value === '') {
            return null;
        }

        $query = Occupation::where('is_active', true);

        return is_numeric($value)
            ? $query->where('id', (int) $value)->first()
            : $query->where('slug', (string) $value)->first();
    }

    /**
     * Collect the location ids implied by the location filters.
     * Returns null when no location filter was given, [] when the given
     * location does not exist, otherwise the location plus all descendants.
     *
     * @return list<int>|null
     */
    public function resolveLocationFilterIds(array $filters): ?array
    {
        foreach (['location_id', 'province_id', 'district_id', 'city_id', 'locality_id'] as $key) {
            if (! empty($filters[$key]) && is_numeric($filters[$key])) {
                $location = Location::find((int) $filters[$key]);
                if ($location === null) {
                    return [];
                }

                return $this->descendantLocationIds($location->id);
            }
        }

        return null;
    }

    /**
     * A location id plus every descendant id below it in the hierarchy.
     *
     * @return list<int>
     */
    public function descendantLocationIds(int $locationId): array
    {
        $ids = [$locationId];
        $frontier = [$locationId];
        $guard = 0;

        while ($frontier !== [] && $guard < 10) {
            $guard++;
            $frontier = Location::whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return array_values(array_unique($ids));
    }
}
