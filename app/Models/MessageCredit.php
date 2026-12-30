<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageCredit extends Model
{
    protected $fillable = ['tenant_id', 'message_pack_id', 'subscription_payment_id', 'source', 'total', 'remaining', 'expires_at', 'note'];

    protected $casts = ['expires_at' => 'datetime'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pack()
    {
        return $this->belongsTo(MessagePack::class, 'message_pack_id');
    }

    public function scopeUsable($query)
    {
        return $query->where('remaining', '>', 0)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
