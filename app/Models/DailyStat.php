<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DailyStat extends Model
{
    protected $table = 'daily_stats';

    protected $fillable = [
        'province', 'fuel_type', 'is_self',
        'reference_date',
        'price_min', 'price_max', 'price_avg', 'price_med',
        'station_count',
    ];

    protected $casts = [
        'is_self'        => 'boolean',
        'reference_date' => 'date',
        'price_min'      => 'decimal:3',
        'price_max'      => 'decimal:3',
        'price_avg'      => 'decimal:3',
        'price_med'      => 'decimal:3',
    ];

    // ─── Scope ────────────────────────────────────────────────────

    public function scopeForFuel(Builder $q, string $fuel, bool $isSelf = true): Builder
    {
        return $q->where('fuel_type', $fuel)->where('is_self', $isSelf);
    }

    public function scopeForProvince(Builder $q, string $province): Builder
    {
        return $q->where('province', strtoupper($province));
    }

    public function scopeLastDays(Builder $q, int $days): Builder
    {
        return $q->where('reference_date', '>=', now()->subDays($days)->toDateString());
    }

    // ─── Helper ───────────────────────────────────────────────────

    public function spread(): ?float
    {
        if ($this->price_min === null || $this->price_max === null) return null;
        return round($this->price_max - $this->price_min, 3);
    }
}
