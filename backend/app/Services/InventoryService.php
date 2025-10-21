<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    /**
     * 在庫引当（悲観ロック）
     *
     * @throws \Exception
     */
    public function reserveInventory(string $variantId, int $quantity, ?string $locationId = null): void
    {
        DB::transaction(function () use ($variantId, $quantity, $locationId) {
            $query = InventoryItem::where('variant_id', $variantId)
                ->lockForUpdate(); // 悲観ロック

            if ($locationId) {
                $query->where('location_id', $locationId);
            } else {
                // デフォルトロケーション or 在庫が多い順
                $query->orderByRaw('(quantity - reserved_quantity) DESC');
            }

            $inventoryItem = $query->first();

            if (!$inventoryItem) {
                throw new \Exception("Inventory not found for variant: {$variantId}");
            }

            $availableQuantity = $inventoryItem->quantity - $inventoryItem->reserved_quantity;

            if ($availableQuantity < $quantity && !$inventoryItem->allow_backorder) {
                throw new \Exception("Insufficient inventory. Available: {$availableQuantity}, Requested: {$quantity}");
            }

            $inventoryItem->reserved_quantity += $quantity;
            $inventoryItem->save();

            Log::info('Inventory reserved', [
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'inventory_item_id' => $inventoryItem->id,
            ]);
        });
    }

    /**
     * 在庫確定減算（注文確定時）
     */
    public function confirmInventory(string $variantId, int $quantity, ?string $locationId = null): void
    {
        DB::transaction(function () use ($variantId, $quantity, $locationId) {
            $query = InventoryItem::where('variant_id', $variantId)
                ->lockForUpdate();

            if ($locationId) {
                $query->where('location_id', $locationId);
            }

            $inventoryItem = $query->first();

            if (!$inventoryItem) {
                throw new \Exception("Inventory not found for variant: {$variantId}");
            }

            $inventoryItem->quantity -= $quantity;
            $inventoryItem->reserved_quantity -= $quantity;
            $inventoryItem->save();

            Log::info('Inventory confirmed', [
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'remaining_quantity' => $inventoryItem->quantity,
            ]);
        });
    }

    /**
     * 在庫予約解除（注文キャンセル時）
     */
    public function releaseReservation(string $variantId, int $quantity, ?string $locationId = null): void
    {
        DB::transaction(function () use ($variantId, $quantity, $locationId) {
            $query = InventoryItem::where('variant_id', $variantId)
                ->lockForUpdate();

            if ($locationId) {
                $query->where('location_id', $locationId);
            }

            $inventoryItem = $query->first();

            if (!$inventoryItem) {
                Log::warning('Inventory not found for release', ['variant_id' => $variantId]);
                return;
            }

            $inventoryItem->reserved_quantity = max(0, $inventoryItem->reserved_quantity - $quantity);
            $inventoryItem->save();

            Log::info('Inventory reservation released', [
                'variant_id' => $variantId,
                'quantity' => $quantity,
            ]);
        });
    }

    /**
     * 在庫復元（返品時）
     */
    public function restoreInventory(string $variantId, int $quantity, ?string $locationId = null): void
    {
        DB::transaction(function () use ($variantId, $quantity, $locationId) {
            $query = InventoryItem::where('variant_id', $variantId)
                ->lockForUpdate();

            if ($locationId) {
                $query->where('location_id', $locationId);
            }

            $inventoryItem = $query->first();

            if (!$inventoryItem) {
                throw new \Exception("Inventory not found for variant: {$variantId}");
            }

            $inventoryItem->quantity += $quantity;
            $inventoryItem->save();

            Log::info('Inventory restored', [
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'new_quantity' => $inventoryItem->quantity,
            ]);
        });
    }

    /**
     * 在庫アラートチェック
     */
    public function checkLowStock(string $merchantId): array
    {
        $lowStockItems = InventoryItem::whereHas('variant.product', function ($query) use ($merchantId) {
            $query->where('merchant_id', $merchantId);
        })
        ->whereRaw('(quantity - reserved_quantity) <= threshold_alert')
        ->with('variant.product')
        ->get();

        return $lowStockItems->map(function ($item) {
            return [
                'variant_id' => $item->variant_id,
                'product_title' => $item->variant->product->title,
                'variant_title' => $item->variant->title,
                'available_quantity' => $item->available_quantity,
                'threshold' => $item->threshold_alert,
            ];
        })->toArray();
    }

    /**
     * 一括在庫調整（CSV/APIインポート用）
     */
    public function bulkAdjust(array $adjustments): array
    {
        $results = [];

        DB::transaction(function () use ($adjustments, &$results) {
            foreach ($adjustments as $adjustment) {
                try {
                    $inventoryItem = InventoryItem::where('variant_id', $adjustment['variant_id'])
                        ->where('location_id', $adjustment['location_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$inventoryItem) {
                        $results[] = [
                            'variant_id' => $adjustment['variant_id'],
                            'success' => false,
                            'error' => 'Inventory item not found',
                        ];
                        continue;
                    }

                    $inventoryItem->quantity += $adjustment['adjustment'];
                    $inventoryItem->save();

                    $results[] = [
                        'variant_id' => $adjustment['variant_id'],
                        'success' => true,
                        'new_quantity' => $inventoryItem->quantity,
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'variant_id' => $adjustment['variant_id'],
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }
        });

        return $results;
    }
}
