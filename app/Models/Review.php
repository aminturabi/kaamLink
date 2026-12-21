<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'customer_id',
        'worker_profile_id',
        'rating',
        'comment',
        'worker_reply',
        'worker_reply_at',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'worker_reply_at' => 'datetime',
            'is_hidden' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    /**
     * Public projection. Only the reviewer's display name is shown —
     * never phone, email, or address. Hidden reviews are never returned
     * through this method; callers must scope to visible() first.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'booking_number' => $this->booking?->booking_number,
            'reviewer_name' => $this->customer?->name,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'worker_reply' => $this->worker_reply,
            'worker_reply_at' => $this->worker_reply_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }

    /**
     * Admin projection: adds the moderation flag. Never includes contact
     * details either.
     *
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return array_merge($this->toPublicArray(), [
            'is_hidden' => $this->is_hidden,
            'customer_id' => $this->customer_id,
            'worker_profile_id' => $this->worker_profile_id,
            'worker_name' => $this->workerProfile?->display_name,
        ]);
    }
}
