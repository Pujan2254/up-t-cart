<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MeasurementService;
use App\Services\OrderService;
use App\Services\Payment\GMOPGClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(
        protected GMOPGClient $gmopg,
        protected OrderService $orderService,
        protected MeasurementService $measurementService
    ) {}

    /**
     * GMOPG Webhook受信
     */
    public function handleGMOPG(Request $request)
    {
        // 署名検証
        $signature = $request->header('X-GMOPG-Signature');
        if (!$this->gmopg->verifyWebhookSignature($request->all(), $signature)) {
            Log::warning('GMOPG webhook signature verification failed');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $orderNumber = $request->input('OrderID');
        $status = $request->input('Status');
        $tranId = $request->input('TranID');

        Log::info('GMOPG webhook received', [
            'order_number' => $orderNumber,
            'status' => $status,
            'tran_id' => $tranId,
        ]);

        try {
            $payment = Payment::whereHas('order', function ($query) use ($orderNumber) {
                $query->where('order_number', $orderNumber);
            })->firstOrFail();

            // ステータスに応じて処理
            match ($status) {
                'CAPTURE' => $this->handlePaymentCapture($payment, $request->all()),
                'CANCEL' => $this->handlePaymentCancel($payment),
                'RETURN' => $this->handlePaymentReturn($payment),
                default => Log::warning('Unknown GMOPG status', ['status' => $status]),
            };

            return response()->json(['message' => 'Webhook processed']);
        } catch (\Exception $e) {
            Log::error('GMOPG webhook processing failed', [
                'error' => $e->getMessage(),
                'order_number' => $orderNumber,
            ]);

            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    protected function handlePaymentCapture(Payment $payment, array $webhookData): void
    {
        $payment->update([
            'status' => 'captured',
            'gmopg_transaction_id' => $webhookData['TranID'],
            'gmopg_response' => $webhookData,
            'captured_at' => now(),
        ]);

        // Order status更新
        $this->orderService->updateStatus($payment->order, 'paid');

        // 計測イベント送信（二系統）
        $this->measurementService->sendPurchaseEvent($payment->order);
        $this->measurementService->sendToGTMServerSide($payment->order);
        $this->measurementService->sendPostback($payment->order);
    }

    protected function handlePaymentCancel(Payment $payment): void
    {
        $payment->update(['status' => 'failed']);
        $this->orderService->updateStatus($payment->order, 'cancelled');
    }

    protected function handlePaymentReturn(Payment $payment): void
    {
        $payment->update([
            'status' => 'refunded',
            'refunded_at' => now(),
        ]);
        $this->orderService->updateStatus($payment->order, 'refunded');
    }

    /**
     * Server-Side計測イベント受信（フロントエンドからの補完用）
     */
    public function handleServerSideEvent(Request $request)
    {
        $validated = $request->validate([
            'event_name' => 'required|in:purchase,refund',
            'order_id' => 'required|uuid|exists:orders,id',
            'client_id' => 'nullable|string',
            'utm_params' => 'nullable|array',
        ]);

        Log::info('Server-side event received', $validated);

        // GA4/GTM-SSへ転送（フロント計測が失敗した場合のフォールバック）
        try {
            $order = \App\Models\Order::findOrFail($validated['order_id']);
            $this->measurementService->sendToGTMServerSide($order, $validated['event_name']);
        } catch (\Exception $e) {
            Log::error('Server-side event processing failed', [
                'error' => $e->getMessage(),
                'event' => $validated,
            ]);
        }

        return response()->noContent();
    }
}
