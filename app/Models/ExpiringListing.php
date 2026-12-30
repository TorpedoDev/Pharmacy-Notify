<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

class ExpiringListing extends Model
{
    protected $fillable = [
        'tenant_id',
        'medication_name',
        'sale_price',
        'quantity',
        'expiry_date',
        'status',
        'created_by',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'expiry_date' => 'date',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orders()
    {
        return $this->hasMany(MarketplaceOrder::class);
    }

    /**
     * Listings other pharmacies can still order from. A pharmacy whose
     * subscription ended cannot sell, so its listings are hidden.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereHas('tenant', fn (Builder $tenant) => $tenant->withActiveSubscription());
    }

    public function isOrderable(): bool
    {
        return $this->status === 'active'
            && $this->quantity > 0
            && $this->expiry_date->gte(now()->startOfDay())
            && $this->tenant->hasActiveSubscription();
    }
}
