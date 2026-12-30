<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\SubscriptionPaymentRequest;
use App\Models\MessagePack;
use App\Models\Plan;
use App\Services\MessageQuota;
use App\Models\SubscriptionPayment;

/**
 * The pharmacy's subscription page: where it stands, plans, and paying by
 * InstaPay. Not behind the "subscribed" middleware, an expired pharmacy must
 * be able to reach it.
 */
class BillingController extends Controller
{
    public function index()
    {
        $tenant = auth('web')->user()->tenant;

        $state = $tenant->subscriptionState();
        $current = $tenant->currentSubscription()?->load('plan');
        $upcoming = $tenant->upcomingSubscription()?->load('plan');
        $latest = $tenant->subscriptions()->with('plan')->orderByDesc('end_at')->first();
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $payments = $tenant->payments()->with(['plan', 'pack'])->latest()->limit(10)->get();
        $packs = MessagePack::where('is_active', true)->orderBy('messages')->get();
        $messages = app(MessageQuota::class)->summary($tenant);
        $credits = $tenant->messageCredits()->usable()->orderByRaw('expires_at is null, expires_at asc')->get();
        $pendingPayment = $tenant->payments()->where('status', 'pending')->latest()->first();

        return view('user.billing.index', compact(
            'tenant', 'state', 'current', 'upcoming', 'latest', 'plans', 'payments', 'pendingPayment', 'packs', 'messages', 'credits'
        ));
    }

    public function storePayment(SubscriptionPaymentRequest $request)
    {
        $tenant = auth('web')->user()->tenant;

        if ($tenant->payments()->where('status', 'pending')->exists()) {
            return redirect()->route('billing.index')
                ->with('error', __('custom.You already have a payment waiting for review'));
        }

        $data = $request->validated();
        $plan = ! empty($data['plan_id']) ? Plan::where('is_active', true)->findOrFail($data['plan_id']) : null;
        $pack = ! empty($data['message_pack_id']) ? MessagePack::where('is_active', true)->findOrFail($data['message_pack_id']) : null;

        SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan?->id,
            'message_pack_id' => $pack?->id,
            'amount' => $plan?->price ?? $pack->price,
            'method' => 'instapay',
            'reference' => $data['reference'],
            // private disk: receipts are only opened by admins
            'receipt_path' => $request->file('receipt')->store('payment-receipts', 'local'),
            'status' => 'pending',
        ]);

        return redirect()->route('billing.index')
            ->with('success', __('custom.Your payment was sent, we will review it shortly'));
    }
}
