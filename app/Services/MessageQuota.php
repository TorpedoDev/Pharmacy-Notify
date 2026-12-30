<?php

namespace App\Services;

use App\Models\MessageCredit;
use App\Models\MessagePack;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * WhatsApp message balance of a pharmacy.
 *
 * 1. The plan's monthly quota (renews every month of the subscription, what is left is not carried over;
 *    a free trial has its own small quota; a plan without a limit is unlimited).
 * 2. Extra credits bought as message packs (or gifted by the admin), oldest expiry first.
 *
 * A message is charged once, right before it is sent, and given back when it fails.
 */
class MessageQuota
{
    /** @return array{has_subscription:bool,is_trial:bool,unlimited:bool,limit:?int,used:int,plan_remaining:?int,credits:int,total_remaining:?int,cycle_ends_at:?Carbon,percent_used:?int,low:bool}  */
    public function summary(Tenant $tenant): array
    {
        $subscription = $tenant->currentSubscription();
        $limit = 0;
        $used = 0;
        $cycleEnds = null;
        $isTrial = false;

        if ($subscription) {
            $isTrial = (bool) $subscription->is_trial;
            $limit = $isTrial ? config('billing.trial_messages') : $subscription->loadMissing('plan')->plan?->monthly_messages;

            [$from, $to] = $this->cycle($subscription);
            $cycleEnds = $to;
            $used = WhatsAppMessage::where('tenant_id', $tenant->id)
                ->where('charged_from', 'plan')
                ->where('charged_at', '>=', $from)
                ->where('charged_at', '<', $to)
                ->count();
        }

        $unlimited = $subscription && $limit === null;
        $planRemaining = $unlimited ? null : max(0, (int) $limit - $used);
        $credits = (int) MessageCredit::usable()->where('tenant_id', $tenant->id)->sum('remaining');
        $percent = (! $unlimited && $limit > 0) ? (int) min(100, round($used / $limit * 100)) : null;
        $total = $unlimited ? null : $planRemaining + $credits;

        return [
            'has_subscription' => (bool) $subscription,
            'is_trial' => $isTrial,
            'unlimited' => (bool) $unlimited,
            'limit' => $unlimited ? null : (int) $limit,
            'used' => $used,
            'plan_remaining' => $planRemaining,
            'credits' => $credits,
            'total_remaining' => $total,
            'cycle_ends_at' => $cycleEnds,
            // running out: the quota is mostly used and no extra credit covers it
            'low' => ! $unlimited && ($total === 0 || ($percent !== null && $percent >= config('billing.low_balance_percent', 80) && $credits === 0)),
            'percent_used' => $percent,
        ];
    }

    public function canSend(Tenant $tenant): bool
    {
        $remaining = $this->summary($tenant)['total_remaining'];

        return $remaining === null || $remaining > 0;
    }

    /**
     * Takes one message from the balance. false = nothing left.
     */
    public function charge(WhatsAppMessage $message): bool
    {
        if ($message->charged_from) {
            return true; // a retry of a message that was already charged
        }

        return DB::transaction(function () use ($message) {
            $tenant = Tenant::whereKey($message->tenant_id)->lockForUpdate()->first();

            if (! $tenant) {
                return false;
            }

            $summary = $this->summary($tenant);

            if ($summary['unlimited']) {
                $message->update(['charged_from' => 'unlimited', 'charged_at' => now()]);

                return true;
            }

            if ($summary['plan_remaining'] > 0) {
                $message->update(['charged_from' => 'plan', 'charged_at' => now()]);

                return true;
            }

            $credit = MessageCredit::usable()->where('tenant_id', $tenant->id)
                ->orderByRaw('expires_at is null, expires_at asc')->orderBy('id')
                ->lockForUpdate()->first();

            if (! $credit) {
                return false;
            }

            $credit->decrement('remaining');
            $message->update(['charged_from' => 'credit', 'charged_credit_id' => $credit->id, 'charged_at' => now()]);

            return true;
        });
    }

    /**
     * Gives the message back (it was not delivered).
     */
    public function refund(WhatsAppMessage $message): void
    {
        if (! $message->charged_from) {
            return;
        }

        DB::transaction(function () use ($message) {
            if ($message->charged_from === 'credit' && $message->charged_credit_id) {
                $credit = MessageCredit::whereKey($message->charged_credit_id)->lockForUpdate()->first();

                if ($credit && $credit->remaining < $credit->total) {
                    $credit->increment('remaining');
                }
            }

            $message->update(['charged_from' => null, 'charged_credit_id' => null, 'charged_at' => null]);
        });
    }

    public function grant(Tenant $tenant, int $messages, string $source, ?MessagePack $pack = null, ?\Carbon\Carbon $expiresAt = null, ?SubscriptionPayment $payment = null, ?string $note = null): MessageCredit
    {
        return MessageCredit::create([
            'tenant_id' => $tenant->id,
            'message_pack_id' => $pack?->id,
            'subscription_payment_id' => $payment?->id,
            'source' => $source,
            'total' => $messages,
            'remaining' => $messages,
            'expires_at' => $expiresAt,
            'note' => $note,
        ]);
    }

    /**
     * The current monthly window of a subscription: it starts on the subscription's start date and renews monthly.
     *
     * @return array{0:Carbon,1:Carbon}
     */
    private function cycle(Subscription $subscription): array
    {
        $start = Carbon::parse($subscription->start_at)->startOfDay();
        $months = max(0, (int) floor($start->diffInMonths(now(), false)));

        $from = $start->copy()->addMonthsNoOverflow($months);
        $to = $start->copy()->addMonthsNoOverflow($months + 1);
        $end = Carbon::parse($subscription->end_at)->startOfDay();

        return [$from, $to->greaterThan($end) ? $end : $to];
    }
}
