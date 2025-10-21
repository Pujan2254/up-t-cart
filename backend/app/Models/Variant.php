<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variant extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'title',
        'price',
        'weight_grams',
        'options',
        'position',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'weight_grams' => 'decimal:2',
        'options' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function getTotalAvailableQuantityAttribute(): int
    {
        return $this->inventoryItems->sum(function ($item) {
            return $item->quantity - $item->reserved_quantity;
        });
    }
}
