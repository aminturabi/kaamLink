<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Occupation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'slug',
        'name_en',
        'name_ur',
        'name_ps',
        'normalized_key',
        'description_en',
        'description_ur',
        'description_ps',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Occupation $occupation): void {
            $occupation->normalized_key = self::normalizeName($occupation->name_en);

            if (empty($occupation->slug)) {
                $occupation->slug = Str::slug($occupation->name_en);
            }
        });
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)->trim()->lower()->squish()->toString();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(OccupationCategory::class, 'category_id');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(OccupationAlias::class, 'occupation_id')->orderBy('alias_name');
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(WorkerProfile::class, 'worker_occupations')
            ->withPivot(['years_experience', 'is_primary', 'is_active'])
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

    public function localizedDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'ur' => $this->description_ur ?: $this->description_en,
            'ps' => $this->description_ps ?: $this->description_ur ?: $this->description_en,
            default => $this->description_en,
        };
    }
}
