<?php

namespace App\Models;

use App\Enums\CommissionRuleScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'scope',
        'occupation_category_id',
        'location_id',
        'percentage',
        'effective_from',
        'effective_to',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scope' => CommissionRuleScope::class,
            'percentage' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(OccupationCategory::class, 'occupation_category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Rules in force on a date: active flag set and inside the effective window. */
    public function scopeEffectiveOn(Builder $query, string $date): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', $date))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArrayFor(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'scope' => $this->scope->value,
            'occupation_category_id' => $this->occupation_category_id,
            'category_name' => $this->category?->localizedName($locale),
            'location_id' => $this->location_id,
            'location_name' => $this->location?->localizedName($locale),
            'percentage' => $this->percentage,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            'is_active' => $this->is_active,
            'created_by_name' => $this->creator?->name,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
