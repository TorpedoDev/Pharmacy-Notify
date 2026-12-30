<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\MessagePack;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every rule about trials, renewals and payment approval lives here so the
 * landing page signup, the billing page and the admin panel stay consistent.
 */
class SubscriptionService
{
    /**
     * Free trial on the plan the pharmacy chose at registration.
     */
    public function startTrial(Tenant $tenant, Plan $plan): Subscription
    {
        $start = today();

        return Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addDays(config('billing.trial_days')),
            'is_trial' => true,
        ]);
    }

    /**
     * A paid subscription starts when the last one ends (so the free trial days
     * are never lost), or today when there is nothing running.
     */
    public function nextStartDate(Tenant $tenant): Carbon
    {
        $lastEnd = Subscription::where('tenant_id', $tenant->id)->max('end_at');

        if ($lastEnd && Carbon::parse($lastEnd)->startOfDay()->gt(today())) {
            return Carbon::parse($lastEnd)->startOfDay();
        }

        return today();
    }

    /**
     * Approve a payment: create the paid subscription and close the payment.
     */
    public function approve(SubscriptionPayment $payment, ?Admin $admin = null): ?Subscription
    {
        return DB::transaction(function () use ($payment, $admin) {
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $payment->isPending()) {
                throw ValidationException::withMessages([
                    'status' => __('custom.This payment was already reviewed'),
                ]);
            }

            // A message pack: the balance is added, the subscription is not touched.
            if ($payment->message_pack_id) {
                $pack = MessagePack::findOrFail($payment->message_pack_id);

                app(MessageQuota::class)->grant($payment->tenant, $pack->messages, 'purchase', $pack, $pack->expiryFrom(now()), $payment);

                $payment->update([
                    'status' => 'approved',
                    'reviewed_by' => $admin?->id,
                    'reviewed_at' => now(),
                ]);

                return null;
            }

            $plan = Plan::findOrFail($payment->plan_id);
            $start = $this->nextStartDate($payment->tenant);

            $subscription = Subscription::create([
                'tenant_id' => $payment->tenant_id,
                'plan_id' => $plan->id,
                'start_at' => $start,
                'end_at' => $plan->calculateEndDate($start),
                'is_trial' => false,
            ]);

            $payment->update([
                'status' => 'approved',
                'subscription_id' => $subscription->id,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ]);

            return $subscription;
        });
    }

    public function reject(SubscriptionPayment $payment, ?Admin $admin = null, ?string $note = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $admin, $note) {
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $payment->isPending()) {
                throw ValidationException::withMessages([
                    'status' => __('custom.This payment was already reviewed'),
                ]);
            }

            $payment->update([
                'status' => 'rejected',
                'admin_note' => $note,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ]);

            return $payment;
        });
    }
}
