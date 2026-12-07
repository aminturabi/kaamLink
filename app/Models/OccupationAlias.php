<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OccupationAlias extends Model
{
    use HasFactory;

    protected $fillable = [
        'occupation_id',
        'alias_name',
        'normalized_alias',
        'locale',
    ];

    protected static function booted(): void
    {
        static::saving(function (OccupationAlias $alias): void {
            $alias->normalized_alias = self::normalizeAlias($alias->alias_name);
        });
    }

    public static function normalizeAlias(string $name): string
    {
        return Str::of($name)->trim()->lower()->squish()->toString();
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'occupation_id');
    }
}
