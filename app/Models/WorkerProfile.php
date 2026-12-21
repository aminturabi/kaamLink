<?php

namespace App\Models;

use App\Enums\WorkerAvailabilityStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkerProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'experience_years' => 0,
        'verification_status' => 'pending_review',
        'publication_status' => 'draft',
        'availability_status' => 'available',
        'average_rating' => '0.00',
        'total_completed_jobs' => 0,
    ];

    protected $fillable = [
        'user_id',
        'display_name',
        'headline',
        'bio_en',
        'bio_ur',
        'bio_ps',
        'experience_years',
        'profile_photo_path',
        'verification_status',
        'rejection_reason',
        'review_notes',
        'submitted_at',
        'publication_status',
        'availability_status',
        'approved_at',
        'approved_by',
        'average_rating',
        'total_completed_jobs',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'verification_status' => WorkerVerificationStatus::class,
            'publication_status' => WorkerPublicationStatus::class,
            'availability_status' => WorkerAvailabilityStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'average_rating' => 'decimal:2',
            'total_completed_jobs' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WorkerProfile $profile): void {
            // Domain invariant: unapproved worker profiles can never be published.
            if (
                $profile->publication_status === WorkerPublicationStatus::Published
                && $profile->verification_status !== WorkerVerificationStatus::Approved
            ) {
                $profile->publication_status = WorkerPublicationStatus::Draft;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function occupations(): BelongsToMany
    {
        return $this->belongsToMany(Occupation::class, 'worker_occupations')
            ->withPivot(['years_experience', 'is_primary', 'is_active'])
            ->withTimestamps();
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'worker_locations')
            ->withPivot(['is_primary', 'is_active'])
            ->withTimestamps();
    }

    public function verificationDocuments(): HasMany
    {
        return $this->hasMany(WorkerVerificationDocument::class, 'worker_profile_id')->latest('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'worker_profile_id')->latest('created_at');
    }

    public function commissionTransactions(): HasMany
    {
        return $this->hasMany(CommissionTransaction::class, 'worker_profile_id')->latest('created_at');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(CommissionSettlement::class, 'worker_profile_id')->latest('created_at');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('verification_status', WorkerVerificationStatus::Approved->value)
            ->where('publication_status', WorkerPublicationStatus::Published->value)
            ->whereHas('user', fn (Builder $q) => $q->where('status', 'active'));
    }

    public function localizedBio(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'ur' => $this->bio_ur ?: $this->bio_en,
            'ps' => $this->bio_ps ?: $this->bio_ur ?: $this->bio_en,
            default => $this->bio_en,
        };
    }

    /**
     * Explicit public DTO projection. Never exposes phone, email, or verification files.
     * Inactive occupations and locations are excluded (audit finding B2).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'headline' => $this->headline,
            'bio' => $this->localizedBio($locale),
            'experience_years' => $this->experience_years,
            'availability_status' => $this->availability_status?->value ?? WorkerAvailabilityStatus::Available->value,
            'average_rating' => $this->average_rating,
            'total_completed_jobs' => $this->total_completed_jobs,
            'reviews_count' => $this->reviews()->visible()->count(),
            'occupations' => $this->occupations
                ->filter(fn (Occupation $occ) => (bool) $occ->pivot->is_active && (bool) $occ->is_active)
                ->map(fn (Occupation $occ) => [
                    'id' => $occ->id,
                    'slug' => $occ->slug,
                    'name' => $occ->localizedName($locale),
                    'is_primary' => (bool) $occ->pivot->is_primary,
                ])
                ->values()
                ->all(),
            'locations' => $this->locations
                ->filter(fn (Location $loc) => (bool) $loc->pivot->is_active && (bool) $loc->is_active)
                ->map(fn (Location $loc) => [
                    'id' => $loc->id,
                    'slug' => $loc->slug,
                    'name' => $loc->localizedName($locale),
                    'type' => $loc->type->value,
                    'is_primary' => (bool) $loc->pivot->is_primary,
                ])
                ->values()
                ->all(),
        ];
    }
}
