<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WifiSession extends Model
{
    protected $hidden = [
        'hotspot_password',
    ];

    protected $fillable = [
        'payment_id',
        'router_id',
        'package_id',
        'phone_number',
        'device_mac',
        'router_ip',
        'hotspot_username',
        'router_user_id',
        'status',
        'started_at',
        'expires_at',
        'authorized_at',
        'disconnected_at',
        'last_error',
        'metadata',
        'hotspot_password',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'authorized_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'metadata' => 'array',
            'hotspot_password' => 'encrypted',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
