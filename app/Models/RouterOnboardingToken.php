<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterOnboardingToken extends Model
{
    protected $hidden = [
        'webhook_secret',
    ];

    protected $fillable = [
        'location_id',
        'router_id',
        'router_name',
        'token',
        'webhook_secret',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'webhook_secret' => 'encrypted',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
