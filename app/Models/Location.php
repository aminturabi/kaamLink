<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Location extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'parent_key',
        'type',
        'slug',
        'name_en',
        'name_ur',
        'name_ps',
        'normalized_key',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'parent_key' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Location $location): void {
            $location->parent_key = $location->parent_id ?? 0;
            $location->normalized_key = self::normalizeName($location->name_en);

            if (empty($location->slug)) {
                $location->slug = Str::slug($location->name_en);
            }
        });
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)->trim()->lower()->squish()->toString();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id')->orderBy('sort_order')->orderBy('name_en');
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(WorkerProfile::class, 'worker_locations')
            ->withPivot(['is_primary', 'is_active'])
            ->withTimestamps();
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'ur' => $this->name_ur ?: $this->name_en,
            'ps' => $this->name_ps ?: $this->name_ur ?: $this->name_en,
            default => $this->name_en,
        };
    }

    /**
     * @return list<array{id: int, name_en: string, name_ur: ?string, name_ps: ?string, type: string}>
     */
    public function hierarchyPath(): array
    {
        $trail = [];
        $current = $this;
        $visited = [];

        while ($current !== null && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;
            array_unshift($trail, [
                'id' => $current->id,
                'name_en' => $current->name_en,
                'name_ur' => $current->name_ur,
                'name_ps' => $current->name_ps,
                'type' => $current->type->value,
            ]);
            $current = $current->parent;
        }

        return $trail;
    }
}
