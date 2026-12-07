<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OccupationCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug',
        'name_en',
        'name_ur',
        'name_ps',
        'normalized_key',
        'description_en',
        'description_ur',
        'description_ps',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OccupationCategory $category): void {
            $category->normalized_key = self::normalizeName($category->name_en);

            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name_en);
            }
        });
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)->trim()->lower()->squish()->toString();
    }

    public function occupations(): HasMany
    {
        return $this->hasMany(Occupation::class, 'category_id')->orderBy('sort_order')->orderBy('name_en');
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
