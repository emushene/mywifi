<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Router extends Model
{
    protected $fillable = [
        'location_id',
        'connection_mode',
        'vpn_status',
        'vpn_public_key',
        'vpn_last_handshake_at',
        'name',
        'host',
        'api_port',
        'username',
        'password',
        'use_ssl',
        'is_active',
        'model',
        'identity',
        'routeros_version',
        'architecture',
        'hotspot_server',
        'hotspot_interface',
        'hotspot_url',
        'webhook_secret',
        'onboarding_status',
        'onboarded_at',
        'last_connected_at',
        'last_connection_error',
    ];

    protected $hidden = [
        'password',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'use_ssl' => 'boolean',
            'is_active' => 'boolean',
            'onboarded_at' => 'datetime',
            'last_connected_at' => 'datetime',
            'vpn_last_handshake_at' => 'datetime',
        ];
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_status === 'onboarded';
    }

    public function isPullMode(): bool
    {
        return $this->connection_mode === 'pull';
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function wifiSessions(): HasMany
    {
        return $this->hasMany(WifiSession::class);
    }

    public function configProfile(): HasOne
    {
        return $this->hasOne(RouterConfigProfile::class);
    }
}
