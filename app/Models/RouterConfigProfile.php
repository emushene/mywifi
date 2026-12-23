<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterConfigProfile extends Model
{
    protected $fillable = [
        'router_id',
        'wan_interface',
        'lan_interface',
        'lan_cidr',
        'dhcp_pool_range',
        'hotspot_ssid',
        'dns_name',
        'portal_url',
        'unactivated_expiry_hours',
        'desired_config_hash',
        'applied_config_hash',
        'last_apply_status',
        'last_applied_at',
        'last_apply_error',
    ];

    protected function casts(): array
    {
        return [
            'unactivated_expiry_hours' => 'integer',
            'last_applied_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function isInSync(): bool
    {
        return $this->desired_config_hash !== null
            && $this->applied_config_hash !== null
            && hash_equals($this->desired_config_hash, $this->applied_config_hash);
    }
}
