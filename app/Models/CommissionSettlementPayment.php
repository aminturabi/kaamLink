<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionSettlementPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'settlement_id',
        'amount',
        'reference',
        'notes',
        'collected_by',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CommissionSettlement::class, 'settlement_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArrayFor(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'collected_by_name' => $this->collector?->name,
            'received_at' => $this->received_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
