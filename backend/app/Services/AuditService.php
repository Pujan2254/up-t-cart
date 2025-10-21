<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * 監査ログ記録
     */
    public function log(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?array $beforeState = null,
        ?array $afterState = null
    ): AuditLog {
        $user = Auth::user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'merchant_id' => $user?->merchant_id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_state' => $beforeState,
            'after_state' => $afterState,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * 署名検証
     */
    public function verifySignature(AuditLog $log): bool
    {
        $expectedSignature = hash_hmac(
            'sha256',
            json_encode([
                'user_id' => $log->user_id,
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'timestamp' => $log->created_at,
            ]),
            config('app.key')
        );

        return hash_equals($expectedSignature, $log->signature);
    }
}
