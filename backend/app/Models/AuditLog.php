<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory, HasUuids;

    const UPDATED_AT = null; // Only created_at

    protected $fillable = [
        'user_id',
        'merchant_id',
        'action',
        'entity_type',
        'entity_id',
        'before_state',
        'after_state',
        'ip_address',
        'user_agent',
        'signature',
    ];

    protected $casts = [
        'before_state' => 'array',
        'after_state' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($log) {
            $log->signature = hash_hmac(
                'sha256',
                json_encode([
                    'user_id' => $log->user_id,
                    'action' => $log->action,
                    'entity_type' => $log->entity_type,
                    'entity_id' => $log->entity_id,
                    'timestamp' => $log->created_at ?? now(),
                ]),
                config('app.key')
            );
        });
    }
}
