<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugPrice extends Model
{
    protected $fillable = ['name_key', 'name', 'name_ar', 'current_price', 'previous_price', 'price_changed_at', 'last_update_id'];

    protected $casts = [
        'current_price' => 'decimal:2',
        'previous_price' => 'decimal:2',
        'price_changed_at' => 'date',
    ];

    public function lastUpdate()
    {
        return $this->belongsTo(DrugPriceUpdate::class, 'last_update_id');
    }

    /** Percent change from the previous price, null when the price never changed. */
    public function changePercent(): ?float
    {
        if ($this->previous_price === null || (float) $this->previous_price == 0.0) {
            return null;
        }

        return round(((float) $this->current_price - (float) $this->previous_price) / (float) $this->previous_price * 100, 1);
    }

    public static function keyFor(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }
}
