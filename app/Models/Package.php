<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'location_id',
        'name',
        'description',
        'price',
        'validity_minutes',
        'download_speed',
        'upload_speed',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'validity_minutes' => 'integer',
            'download_speed' => 'integer',
            'upload_speed' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function wifiSessions(): HasMany
    {
        return $this->hasMany(WifiSession::class);
    }

    /**
     * Format package validity minutes into a friendly duration (weeks, days, hours, minutes).
     */
    public function formattedValidity(): string
    {
        $remaining = max(0, (int) $this->validity_minutes);

        if ($remaining === 0) {
            return '0 min';
        }

        $units = [
            ['label' => 'week', 'minutes' => 10080],
            ['label' => 'day', 'minutes' => 1440],
            ['label' => 'hr', 'minutes' => 60],
            ['label' => 'min', 'minutes' => 1],
        ];

        $parts = [];

        foreach ($units as $unit) {
            $value = intdiv($remaining, $unit['minutes']);

            if ($value > 0) {
                $label = $value === 1 || $unit['label'] === 'min'
                    ? $unit['label']
                    : $unit['label'].'s';

                $parts[] = "{$value} {$label}";
                $remaining %= $unit['minutes'];
            }

            if (count($parts) === 2) {
                break;
            }
        }

        return implode(' ', $parts);
    }
}
