<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessagePack extends Model
{
    protected $fillable = ['name', 'messages', 'price', 'validity_months', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function expiryFrom(\Carbon\Carbon $from): ?\Carbon\Carbon
    {
        return $this->validity_months ? $from->copy()->addMonthsNoOverflow($this->validity_months) : null;
    }
}
