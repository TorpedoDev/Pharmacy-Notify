<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A subscription covers [start_at, end_at): the end date itself is the first
 * day WITHOUT access. A 14 day trial that starts today therefore gives exactly
 * 14 days, and a renewal can start on the previous end date with no gap.
 */
class Subscription extends Model
{
    protected $fillable = ['tenant_id' , 'plan_id' , 'start_at' , 'end_at' , 'is_trial'];

    protected $casts = ['is_trial' => 'boolean'];

    public function plan()
    {
        return $this->belongsTo(Plan::class , 'plan_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class , 'tenant_id');
    }

    /**
     * Subscriptions that give access today.
     */
    public function scopeActive(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query->whereDate('start_at', '<=', $today)
            ->whereDate('end_at', '>', $today);
    }

    /**
     * Subscriptions that start in the future (already paid, waiting for the
     * current one to finish).
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('start_at', '>', today()->toDateString());
    }

    public function startDate(): Carbon
    {
        return Carbon::parse($this->start_at)->startOfDay();
    }

    public function endDate(): Carbon
    {
        return Carbon::parse($this->end_at)->startOfDay();
    }

    public function isActive(): bool
    {
        return $this->startDate()->lte(today()) && $this->endDate()->gt(today());
    }

    /**
     * Whole days of access left, counting today. 0 when it is over.
     */
    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->endDate(), false));
    }
}
