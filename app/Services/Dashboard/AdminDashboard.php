<?php

namespace App\Services\Dashboard;

use App\Models\DrugPrice;
use App\Models\DrugPriceUpdate;
use App\Models\Medication;
use App\Models\MarketplaceOrder;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Support\Carbon;

/**
 * Numbers for the platform owner's dashboard.
 */
class AdminDashboard
{
    private const MONTHS = 6;

    public function data(): array
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonth();

        // ---- subscriptions -------------------------------------------------
        $activeQuery = fn () => Subscription::active();
        $trial = $activeQuery()->where('is_trial', true)->distinct('tenant_id')->count('tenant_id');
        $paid = $activeQuery()->where('is_trial', false)->distinct('tenant_id')->count('tenant_id');
        $totalTenants = Tenant::count();
        $withAnySubscription = Subscription::distinct('tenant_id')->count('tenant_id');
        $active = $trial + $paid;
        $expired = max(0, $withAnySubscription - $active);
        $none = max(0, $totalTenants - $withAnySubscription);

        $endingSoon = Subscription::active()
            ->whereDate('end_at', '<=', $today->copy()->addDays(7)->toDateString())
            // already renewed: a paid subscription is waiting to start
            ->whereDoesntHave('tenant.subscriptions', fn ($q) => $q->upcoming())
            ->with(['tenant', 'plan'])
            ->orderBy('end_at')
            ->get();

        // ---- money ---------------------------------------------------------
        $approved = SubscriptionPayment::where('status', 'approved');
        $revenueThisMonth = (float) (clone $approved)->where('reviewed_at', '>=', $monthStart)->sum('amount');
        $revenueLastMonth = (float) (clone $approved)->whereBetween('reviewed_at', [$lastMonthStart, $monthStart])->sum('amount');

        // ---- last 6 months -------------------------------------------------
        $months = collect(range(self::MONTHS - 1, 0))->map(fn ($i) => $monthStart->copy()->subMonths($i));
        $since = $months->first();

        $signups = Tenant::where('created_at', '>=', $since)->pluck('created_at')->countBy(fn ($d) => $d->format('Y-m'));
        $revenueByMonth = SubscriptionPayment::where('status', 'approved')->where('reviewed_at', '>=', $since)
            ->get(['amount', 'reviewed_at'])->groupBy(fn ($p) => $p->reviewed_at->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        // ---- marketplace ---------------------------------------------------
        $ordersByStatus = MarketplaceOrder::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        // ---- plans ---------------------------------------------------------
        $perPlan = Subscription::active()->selectRaw('plan_id, count(distinct tenant_id) as c')->groupBy('plan_id')->pluck('c', 'plan_id');
        $plans = Plan::orderBy('price')->get()->map(fn ($plan) => [
            'name' => $plan->name,
            'count' => (int) ($perPlan[$plan->id] ?? 0),
        ]);

        $lastPriceUpdate = DrugPriceUpdate::latest()->first();

        return [
            'totalTenants' => $totalTenants,
            'newTenantsThisMonth' => Tenant::where('created_at', '>=', $monthStart)->count(),
            'active' => $active,
            'trial' => $trial,
            'paid' => $paid,
            'expired' => $expired,
            'none' => $none,
            'endingSoonCount' => $endingSoon->count(),
            'endingSoon' => $endingSoon->take(5),
            'revenueThisMonth' => $revenueThisMonth,
            'revenueChange' => $revenueLastMonth > 0 ? round(($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth * 100, 1) : null,
            'pendingPayments' => SubscriptionPayment::where('status', 'pending')->count(),
            'pendingPaymentsList' => SubscriptionPayment::where('status', 'pending')->with(['tenant', 'plan'])->oldest()->limit(5)->get(),
            'pendingOrders' => (int) ($ordersByStatus['pending'] ?? 0),
            'ordersToday' => MarketplaceOrder::whereDate('created_at', $today)->count(),
            'ordersByStatus' => $ordersByStatus,
            'latestOrders' => MarketplaceOrder::with(['buyer', 'seller'])->latest()->limit(5)->get(),
            'latestTenants' => Tenant::latest()->limit(5)->get(),
            'monthLabels' => $months->map(fn (Carbon $m) => $m->isoFormat('MMM'))->all(),
            'signupSeries' => $months->map(fn (Carbon $m) => (int) ($signups[$m->format('Y-m')] ?? 0))->all(),
            'revenueSeries' => $months->map(fn (Carbon $m) => (float) ($revenueByMonth[$m->format('Y-m')] ?? 0))->all(),
            'plans' => $plans,
            'sharedMedications' => Medication::shared()->count(),
            'drugPrices' => DrugPrice::count(),
            'lastPriceUpdate' => $lastPriceUpdate?->created_at,
        ];
    }
}
