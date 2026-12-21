<?php

namespace App\Models;

use App\Enums\SettlementStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CommissionSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'settlement_number',
        'worker_profile_id',
        'status',
        'total_amount',
        'paid_amount',
        'collected_by',
        'reference',
        'notes',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SettlementStatus::class,
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CommissionSettlement $settlement): void {
            if (empty($settlement->settlement_number)) {
                $settlement->settlement_number = self::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'STL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (static::where('settlement_number', $number)->exists());

        return $number;
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CommissionSettlementItem::class, 'settlement_id');
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(CommissionTransaction::class, 'commission_settlement_items', 'settlement_id', 'commission_transaction_id')
            ->withPivot('amount_applied')
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CommissionSettlementPayment::class, 'settlement_id')->latest('received_at');
    }

    public function remainingAmount(): float
    {
        return max(0.0, (float) $this->total_amount - (float) $this->paid_amount);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArrayFor(): array
    {
        return [
            'id' => $this->id,
            'settlement_number' => $this->settlement_number,
            'worker_profile_id' => $this->worker_profile_id,
            'worker_name' => $this->workerProfile?->display_name,
            'status' => $this->status->value,
            'total_amount' => $this->total_amount,
            'paid_amount' => $this->paid_amount,
            'remaining_amount' => $this->remainingAmount(),
            'collected_by_name' => $this->collector?->name,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'paid_at' => $this->paid_at?->toDateTimeString(),
            'items' => $this->items->map(fn (CommissionSettlementItem $i) => $i->toArrayFor())->values()->all(),
            'payments' => $this->payments->map(fn (CommissionSettlementPayment $p) => $p->toArrayFor())->values()->all(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
