<?php

namespace App\Models;

use App\Enums\CommissionEntryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CommissionTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'worker_profile_id',
        'commission_rule_id',
        'entry_type',
        'gross_amount',
        'commission_rate',
        'commission_amount',
        'worker_amount',
        'settled_amount',
        'reverses_transaction_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => CommissionEntryType::class,
            'gross_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'worker_amount' => 'decimal:2',
            'settled_amount' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(CommissionRule::class, 'commission_rule_id');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_transaction_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_transaction_id');
    }

    /** Commission entries that still have an unpaid balance. */
    public function scopeUnsettled(Builder $query): Builder
    {
        return $query->where('entry_type', CommissionEntryType::Commission)
            ->whereColumn('commission_amount', '>', 'settled_amount');
    }

    /** Commission still owed to the platform on this entry (0 for reversals). */
    public function outstandingAmount(): float
    {
        if ($this->entry_type !== CommissionEntryType::Commission) {
            return 0.0;
        }

        return max(0.0, (float) $this->commission_amount - (float) $this->settled_amount);
    }

    /**
     * Viewer-scoped projection. A worker sees only their own ledger;
     * the customer never sees the split (their booking amount is all
     * they are shown, on the booking itself).
     *
     * @return array<string, mixed>
     */
    public function toArrayFor(): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'booking_number' => $this->booking?->booking_number,
            'entry_type' => $this->entry_type->value,
            'gross_amount' => $this->gross_amount,
            'commission_rate' => $this->commission_rate,
            'commission_amount' => $this->commission_amount,
            'worker_amount' => $this->worker_amount,
            'settled_amount' => $this->settled_amount,
            'outstanding_amount' => $this->outstandingAmount(),
            'reverses_transaction_id' => $this->reverses_transaction_id,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
