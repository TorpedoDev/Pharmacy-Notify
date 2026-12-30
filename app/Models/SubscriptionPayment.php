<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

class SubscriptionPayment extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected'];

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'message_pack_id',
        'subscription_id',
        'amount',
        'method',
        'reference',
        'receipt_path',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pack()
    {
        return $this->belongsTo(MessagePack::class, 'message_pack_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
