<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    // Forza il nome della tabella al singolare
    protected $table = 'price_history';

    // Aggiornato con reference_date al posto di recorded_at
    protected $fillable = ['station_id', 'fuel_type', 'is_self', 'price', 'reference_date'];

    protected $casts = [
        'is_self' => 'boolean',
        'price' => 'float',
        'reference_date' => 'date', 
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
