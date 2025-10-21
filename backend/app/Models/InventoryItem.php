<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'variant_id',
        'location_id',
        'quantity',
        'reserved_quantity',
        'threshold_alert',
        'allow_backorder',
        'expected_restock_date',
    ];

    protected $casts = [
        'allow_backorder' => 'boolean',
        'expected_restock_date' => 'date',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity - $this->reserved_quantity);
    }

    public function isLowStock(): bool
    {
        return $this->available_quantity <= $this->threshold_alert;
    }

    public function canFulfill(int $requestedQuantity): bool
    {
        return $this->available_quantity >= $requestedQuantity
            || ($this->allow_backorder && config('features.backorder_enabled'));
    }
}
