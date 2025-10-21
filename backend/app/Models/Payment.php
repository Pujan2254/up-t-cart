<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'order_id',
        'payment_method',
        'status',
        'amount',
        'gmopg_transaction_id',
        'gmopg_token',
        'gmopg_response',
        'idempotency_key',
        'authorized_at',
        'captured_at',
        'refunded_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gmopg_response' => 'array',
        'authorized_at' => 'datetime',
        'captured_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isCaptured(): bool
    {
        return $this->status === 'captured';
    }

    public function canRefund(): bool
    {
        return $this->status === 'captured' && $this->refunded_at === null;
    }
}
