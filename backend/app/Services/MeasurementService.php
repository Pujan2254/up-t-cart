<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MeasurementService
{
    /**
     * GA4購入イベント送信（Server-Side）
     */
    public function sendPurchaseEvent(Order $order): void
    {
        $measurementId = config('services.ga4.measurement_id');
        $apiSecret = config('services.ga4.api_secret');

        if (!$measurementId || !$apiSecret) {
            Log::warning('GA4 credentials not configured');
            return;
        }

        $payload = [
            'client_id' => $order->client_id ?? 'server-side-' . $order->id,
            'events' => [
                [
                    'name' => 'purchase',
                    'params' => [
                        'transaction_id' => $order->order_number,
                        'value' => (float) $order->total,
                        'currency' => 'JPY',
                        'tax' => (float) $order->tax_amount,
                        'shipping' => (float) $order->shipping_amount,
                        'items' => $this->buildGA4Items($order),
                    ],
                ],
            ],
        ];

        // UTMパラメータ追加
        if ($order->utm_params) {
            $payload['events'][0]['params'] = array_merge(
                $payload['events'][0]['params'],
                $order->utm_params
            );
        }

        try {
            $response = Http::post(
                "https://www.google-analytics.com/mp/collect?measurement_id={$measurementId}&api_secret={$apiSecret}",
                $payload
            );

            if ($response->successful()) {
                Log::info('GA4 purchase event sent', ['order_id' => $order->id]);
            } else {
                Log::error('GA4 purchase event failed', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('GA4 purchase event exception', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * GTM Server-Side Endpoint経由で送信
     */
    public function sendToGTMServerSide(Order $order, string $eventName = 'purchase'): void
    {
        $endpoint = config('services.gtm.server_side_endpoint');

        if (!$endpoint) {
            Log::warning('GTM Server-Side endpoint not configured');
            return;
        }

        $payload = [
            'event_name' => $eventName,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'merchant_id' => $order->merchant_id,
            'value' => (float) $order->total,
            'currency' => 'JPY',
            'client_id' => $order->client_id,
            'utm_params' => $order->utm_params,
            'items' => $this->buildGA4Items($order),
        ];

        try {
            $response = Http::timeout(10)->post($endpoint, $payload);

            if ($response->successful()) {
                Log::info('GTM-SS event sent', ['order_id' => $order->id, 'event' => $eventName]);
            } else {
                Log::error('GTM-SS event failed', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('GTM-SS event exception', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 外部プラットフォームへPostback（YouTube/LINE attribution）
     */
    public function sendPostback(Order $order): void
    {
        // UTMパラメータから流入元判定
        $source = $order->utm_params['utm_source'] ?? null;

        if ($source === 'youtube') {
            $this->sendYouTubePostback($order);
        } elseif ($source === 'line') {
            $this->sendLINEPostback($order);
        }
    }

    /**
     * YouTube Postback（架空の例）
     */
    protected function sendYouTubePostback(Order $order): void
    {
        // 実際のYouTube Conversion Tracking APIに置き換え
        Log::info('YouTube postback (mock)', [
            'order_id' => $order->id,
            'campaign' => $order->utm_params['utm_campaign'] ?? null,
        ]);
    }

    /**
     * LINE Postback（架空の例）
     */
    protected function sendLINEPostback(Order $order): void
    {
        // LINE公式アカウントのConversion APIに置き換え
        Log::info('LINE postback (mock)', [
            'order_id' => $order->id,
            'campaign' => $order->utm_params['utm_campaign'] ?? null,
        ]);
    }

    /**
     * GA4 Items配列構築
     */
    protected function buildGA4Items(Order $order): array
    {
        return $order->lines->map(function ($line) {
            return [
                'item_id' => $line->variant->sku,
                'item_name' => $line->snapshot['product_title'] ?? 'Unknown',
                'item_variant' => $line->snapshot['variant_title'] ?? null,
                'price' => (float) $line->unit_price,
                'quantity' => $line->quantity,
            ];
        })->toArray();
    }
}
