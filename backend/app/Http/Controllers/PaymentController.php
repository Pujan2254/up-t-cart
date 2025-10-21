<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\Payment\GMOPGClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(
        protected GMOPGClient $gmopg,
        protected OrderService $orderService
    ) {}

    /**
     * 決済Intent作成（GMOPG前処理）
     */
    public function createIntent(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|uuid|exists:orders,id',
            'payment_method' => 'required|in:credit_card,convenience_store,bank_transfer',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        // Idempotency key生成
        $idempotencyKey = Str::uuid()->toString();

        try {
            // GMOPGの取引登録
            $gmopgResponse = $this->gmopg->entryTransaction(
                $order->order_number,
                $order->total
            );

            // Payment レコード作成
            $payment = Payment::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'status' => 'pending',
                'amount' => $order->total,
                'idempotency_key' => $idempotencyKey,
            ]);

            return response()->json([
                'payment_id' => $payment->id,
                'gmopg_shop_id' => config('services.gmopg.shop_id'),
                'gmopg_order_id' => $order->order_number,
                'access_id' => $gmopgResponse['AccessID'],
                'access_pass' => $gmopgResponse['AccessPass'],
                'token_url' => $this->gmopg->getTokenUrl($order->order_number),
                'expires_at' => now()->addMinutes(30),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Payment intent creation failed',
                'errors' => ['general' => [$e->getMessage()]],
            ], 500);
        }
    }

    /**
     * 決済実行（GMOPGトークン受領後）
     */
    public function capture(Request $request, string $id)
    {
        $validated = $request->validate([
            'gmopg_token' => 'required|string',
        ]);

        $payment = Payment::findOrFail($id);
        $order = $payment->order;

        try {
            // GMOPGで決済実行
            $gmopgResponse = $this->gmopg->executeTransaction(
                $order->order_number,
                $request->input('access_id'), // フロントから渡す
                $request->input('access_pass'),
                $validated['gmopg_token']
            );

            // Payment更新
            $payment->update([
                'status' => 'captured',
                'gmopg_transaction_id' => $gmopgResponse['TranID'] ?? null,
                'gmopg_token' => $validated['gmopg_token'],
                'gmopg_response' => $gmopgResponse,
                'captured_at' => now(),
            ]);

            // Order status更新
            $this->orderService->updateStatus($order, 'paid');

            return response()->json($payment->fresh());
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'gmopg_response' => ['error' => $e->getMessage()],
            ]);

            return response()->json([
                'message' => 'Payment capture failed',
                'errors' => ['general' => [$e->getMessage()]],
            ], 402);
        }
    }

    /**
     * 返金処理
     */
    public function refund(Request $request, string $id)
    {
        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
        ]);

        $payment = Payment::findOrFail($id);
        $this->authorize('refund', $payment);

        if (!$payment->canRefund()) {
            return response()->json([
                'message' => 'Payment cannot be refunded',
            ], 400);
        }

        try {
            $refundAmount = $validated['amount'] ?? null;

            $gmopgResponse = $this->gmopg->refund(
                $payment->order->order_number,
                $refundAmount ? (int) $refundAmount : null
            );

            $payment->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'gmopg_response' => array_merge($payment->gmopg_response ?? [], [
                    'refund' => $gmopgResponse,
                ]),
            ]);

            // Order status更新
            $this->orderService->updateStatus($payment->order, 'refunded', $validated['reason'] ?? null);

            return response()->json($payment->fresh());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Refund failed',
                'errors' => ['general' => [$e->getMessage()]],
            ], 500);
        }
    }
}
