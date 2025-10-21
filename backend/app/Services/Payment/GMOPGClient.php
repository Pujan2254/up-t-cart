<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GMOPGClient
{
    protected string $shopId;
    protected string $shopPassword;
    protected string $siteId;
    protected string $sitePassword;
    protected string $apiUrl;
    protected bool $threeDSEnabled;

    public function __construct()
    {
        $this->shopId = config('services.gmopg.shop_id');
        $this->shopPassword = config('services.gmopg.shop_password');
        $this->siteId = config('services.gmopg.site_id');
        $this->sitePassword = config('services.gmopg.site_password');
        $this->apiUrl = config('services.gmopg.api_url');
        $this->threeDSEnabled = config('services.gmopg.3ds_enabled', true);
    }

    /**
     * 取引ID登録（EntryTran）
     */
    public function entryTransaction(string $orderId, float $amount): array
    {
        $params = [
            'ShopID' => $this->shopId,
            'ShopPass' => $this->shopPassword,
            'OrderID' => $orderId,
            'JobCd' => 'CAPTURE', // CAPTURE or AUTH
            'Amount' => (int) $amount,
        ];

        $response = $this->request('/payment/EntryTran.idPass', $params);

        if (isset($response['ErrCode'])) {
            Log::error('GMOPG EntryTran failed', [
                'order_id' => $orderId,
                'error' => $response,
            ]);
            throw new \Exception("GMOPG EntryTran failed: {$response['ErrInfo']}");
        }

        return $response;
    }

    /**
     * 決済実行（ExecTran）- トークン方式
     */
    public function executeTransaction(
        string $orderId,
        string $accessId,
        string $accessPass,
        string $token,
        ?string $memberID = null
    ): array {
        $params = [
            'AccessID' => $accessId,
            'AccessPass' => $accessPass,
            'OrderID' => $orderId,
            'Method' => '1', // 1: 一括払い
            'Token' => $token,
        ];

        if ($memberID) {
            $params['SiteID'] = $this->siteId;
            $params['SitePass'] = $this->sitePassword;
            $params['MemberID'] = $memberID;
        }

        if ($this->threeDSEnabled) {
            $params['Tds2Type'] = '2'; // 3Dセキュア2.0
            $params['RetURL'] = config('app.frontend_url') . '/payment/3ds-callback';
        }

        $response = $this->request('/payment/ExecTran.idPass', $params);

        if (isset($response['ErrCode'])) {
            Log::error('GMOPG ExecTran failed', [
                'order_id' => $orderId,
                'error' => $response,
            ]);
            throw new \Exception("GMOPG ExecTran failed: {$response['ErrInfo']}");
        }

        return $response;
    }

    /**
     * 取引状態照会（SearchTrade）
     */
    public function searchTransaction(string $orderId): array
    {
        $params = [
            'ShopID' => $this->shopId,
            'ShopPass' => $this->shopPassword,
            'OrderID' => $orderId,
        ];

        $response = $this->request('/payment/SearchTrade.idPass', $params);

        if (isset($response['ErrCode'])) {
            throw new \Exception("GMOPG SearchTrade failed: {$response['ErrInfo']}");
        }

        return $response;
    }

    /**
     * 返金（ChangeTran）
     */
    public function refund(string $orderId, ?int $amount = null): array
    {
        $params = [
            'ShopID' => $this->shopId,
            'ShopPass' => $this->shopPassword,
            'OrderID' => $orderId,
            'JobCd' => 'RETURN', // 返金
        ];

        if ($amount !== null) {
            $params['Amount'] = $amount; // 部分返金
        }

        $response = $this->request('/payment/ChangeTran.idPass', $params);

        if (isset($response['ErrCode'])) {
            Log::error('GMOPG Refund failed', [
                'order_id' => $orderId,
                'error' => $response,
            ]);
            throw new \Exception("GMOPG Refund failed: {$response['ErrInfo']}");
        }

        return $response;
    }

    /**
     * Webhook署名検証
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        $secret = config('services.gmopg.webhook_secret');
        $computedSignature = hash_hmac('sha256', json_encode($payload), $secret);

        return hash_equals($computedSignature, $signature);
    }

    /**
     * HTTPリクエスト実行
     */
    protected function request(string $endpoint, array $params): array
    {
        $url = $this->apiUrl . $endpoint;

        $response = Http::asForm()
            ->timeout(30)
            ->post($url, $params);

        if (!$response->successful()) {
            Log::error('GMOPG HTTP request failed', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \Exception('GMOPG API request failed');
        }

        // GMOPGはキー=値形式で返却されるのでパース
        parse_str($response->body(), $result);

        return $result;
    }

    /**
     * トークン取得用URL生成
     */
    public function getTokenUrl(string $orderId): string
    {
        return $this->apiUrl . '/payment/GetToken.idPass?' . http_build_query([
            'ShopID' => $this->shopId,
            'OrderID' => $orderId,
        ]);
    }
}
