<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

class MarketplaceOrder extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'rejected', 'delivered', 'cancelled'];

    /**
     * Allowed status transitions.
     */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['delivered', 'cancelled'],
        'rejected' => [],
        'delivered' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'expiring_listing_id',
        'buyer_tenant_id',
        'seller_tenant_id',
        'medication_name',
        'unit_price',
        'quantity',
        'total_price',
        'expiry_date',
        'status',
        'note',
        'ordered_by',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'expiry_date' => 'date',
        ];
    }

    public function listing()
    {
        return $this->belongsTo(ExpiringListing::class, 'expiring_listing_id');
    }

    public function buyer()
    {
        return $this->belongsTo(Tenant::class, 'buyer_tenant_id');
    }

    public function seller()
    {
        return $this->belongsTo(Tenant::class, 'seller_tenant_id');
    }

    public function orderedBy()
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }
}
