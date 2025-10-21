<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Variant;
use App\Notifications\OrderConfirmed;
use App\Notifications\OrderShipped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AuditService $auditService
    ) {}

    /**
     * 注文作成（カート→注文変換）
     */
    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            // 在庫チェック＆予約
            foreach ($data['lines'] as $line) {
                $variant = Variant::findOrFail($line['variant_id']);
                $this->inventoryService->reserveInventory(
                    $variant->id,
                    $line['quantity']
                );
            }

            // 注文作成
            $order = Order::create([
                'merchant_id' => $data['merchant_id'],
                'user_id' => $data['user_id'] ?? null,
                'status' => 'pending',
                'subtotal' => $this->calculateSubtotal($data['lines']),
                'tax_amount' => $this->calculateTax($data['lines']),
                'shipping_amount' => $data['shipping_amount'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'total' => 0, // 後で計算
                'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
                'customer_info' => $data['customer_info'],
                'utm_params' => $data['utm_params'] ?? null,
                'client_id' => $data['client_id'] ?? null,
            ]);

            // OrderLine作成
            foreach ($data['lines'] as $line) {
                $variant = Variant::with('product')->findOrFail($line['variant_id']);

                OrderLine::create([
                    'order_id' => $order->id,
                    'variant_id' => $variant->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $variant->price,
                    'subtotal' => $variant->price * $line['quantity'],
                    'tax_amount' => $this->calculateLineTax($variant, $line['quantity']),
                    'discount_amount' => 0,
                    'snapshot' => [
                        'product_title' => $variant->product->title,
                        'variant_title' => $variant->title,
                        'sku' => $variant->sku,
                        'price' => $variant->price,
                    ],
                ]);
            }

            // クーポン適用
            if (!empty($data['coupon_code'])) {
                $this->applyCoupon($order, $data['coupon_code']);
            }

            // 合計金額再計算
            $order->total = $order->subtotal + $order->tax_amount + $order->shipping_amount - $order->discount_amount;
            $order->save();

            $this->auditService->log('created', 'Order', $order->id, null, $order->toArray());

            Log::info('Order created', ['order_id' => $order->id, 'order_number' => $order->order_number]);

            return $order->load('lines.variant.product', 'merchant');
        });
    }

    /**
     * 注文ステータス更新
     */
    public function updateStatus(Order $order, string $newStatus, ?string $notes = null): Order
    {
        $oldStatus = $order->status;

        DB::transaction(function () use ($order, $newStatus, $oldStatus, $notes) {
            $order->status = $newStatus;

            // ステータス別処理
            match ($newStatus) {
                'paid' => $this->handlePaid($order),
                'processing' => $this->handleProcessing($order),
                'shipped' => $this->handleShipped($order),
                'cancelled' => $this->handleCancelled($order),
                'refunded' => $this->handleRefunded($order),
                default => null,
            };

            $order->save();

            $this->auditService->log(
                'status_changed',
                'Order',
                $order->id,
                ['status' => $oldStatus],
                ['status' => $newStatus, 'notes' => $notes]
            );

            Log::info('Order status updated', [
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);
        });

        return $order->fresh();
    }

    /**
     * 支払完了処理
     */
    protected function handlePaid(Order $order): void
    {
        $order->paid_at = now();

        // 在庫を予約→確定に変更
        foreach ($order->lines as $line) {
            $this->inventoryService->confirmInventory($line->variant_id, $line->quantity);
        }

        // 顧客へ確認メール送信
        if ($email = $order->customer_info['email'] ?? null) {
            // Mail::to($email)->send(new OrderConfirmed($order));
        }
    }

    /**
     * 処理中
     */
    protected function handleProcessing(Order $order): void
    {
        // 事業者へ通知（実装例）
        Log::info('Order processing started', ['order_id' => $order->id]);
    }

    /**
     * 出荷完了処理
     */
    protected function handleShipped(Order $order): void
    {
        $order->shipped_at = now();

        // 顧客へ出荷通知メール
        if ($email = $order->customer_info['email'] ?? null) {
            // Mail::to($email)->send(new OrderShipped($order));
        }
    }

    /**
     * キャンセル処理
     */
    protected function handleCancelled(Order $order): void
    {
        $order->cancelled_at = now();

        // 在庫予約解除
        foreach ($order->lines as $line) {
            if ($order->isPaid()) {
                // 支払済の場合は在庫も復元
                $this->inventoryService->restoreInventory($line->variant_id, $line->quantity);
            } else {
                // 未払いの場合は予約解除のみ
                $this->inventoryService->releaseReservation($line->variant_id, $line->quantity);
            }
        }
    }

    /**
     * 返金処理
     */
    protected function handleRefunded(Order $order): void
    {
        // 在庫復元
        foreach ($order->lines as $line) {
            $this->inventoryService->restoreInventory($line->variant_id, $line->quantity);
        }
    }

    /**
     * 小計計算
     */
    protected function calculateSubtotal(array $lines): float
    {
        $subtotal = 0;

        foreach ($lines as $line) {
            $variant = Variant::findOrFail($line['variant_id']);
            $subtotal += $variant->price * $line['quantity'];
        }

        return $subtotal;
    }

    /**
     * 税額計算（標準税率10%、軽減税率8%）
     */
    protected function calculateTax(array $lines): float
    {
        $tax = 0;

        foreach ($lines as $line) {
            $variant = Variant::with('product')->findOrFail($line['variant_id']);
            $tax += $this->calculateLineTax($variant, $line['quantity']);
        }

        return $tax;
    }

    protected function calculateLineTax(Variant $variant, int $quantity): float
    {
        $taxRate = match ($variant->product->tax_class) {
            'standard' => 0.10,
            'reduced' => 0.08,
            'exempt' => 0.0,
            default => 0.10,
        };

        return round($variant->price * $quantity * $taxRate, 2);
    }

    /**
     * クーポン適用
     */
    protected function applyCoupon(Order $order, string $couponCode): void
    {
        $coupon = \App\Models\Coupon::where('code', $couponCode)
            ->where('merchant_id', $order->merchant_id)
            ->first();

        if (!$coupon || !$coupon->isValid($order->subtotal)) {
            throw new \Exception("Invalid or expired coupon: {$couponCode}");
        }

        $discountAmount = $coupon->calculateDiscount($order->subtotal);

        $order->coupons()->attach($coupon->id, ['discount_applied' => $discountAmount]);
        $order->discount_amount += $discountAmount;

        $coupon->increment('usage_count');
    }
}
