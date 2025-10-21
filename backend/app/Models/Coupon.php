<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Coupon extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'merchant_id',
        'code',
        'discount_type',
        'discount_value',
        'min_purchase_amount',
        'usage_limit',
        'usage_count',
        'valid_from',
        'valid_until',
        'conditions',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_purchase_amount' => 'decimal:2',
        'conditions' => 'array',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'coupon_order')
            ->withPivot('discount_applied')
            ->withTimestamps();
    }

    public function isValid(float $orderAmount = 0): bool
    {
        // Check validity period
        if ($this->valid_from && now()->isBefore($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && now()->isAfter($this->valid_until)) {
            return false;
        }

        // Check usage limit
        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        // Check minimum purchase amount
        if ($orderAmount < $this->min_purchase_amount) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $orderAmount): float
    {
        if (!$this->isValid($orderAmount)) {
            return 0;
        }

        return match ($this->discount_type) {
            'percentage' => $orderAmount * ($this->discount_value / 100),
            'fixed' => min($this->discount_value, $orderAmount),
            'free_shipping' => 0, // Handled separately in shipping calculation
            default => 0,
        };
    }
}
