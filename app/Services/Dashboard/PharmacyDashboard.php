<?php

namespace App\Services\Dashboard;

use App\Models\DrugPrice;
use App\Models\ExpiringListing;
use App\Models\MarketplaceOrder;
use App\Models\Medication;
use App\Models\MissingMedication;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Prescription;
use App\Models\Tenant;
use App\Models\WhatsAppMessage;

/**
 * Numbers for one pharmacy's dashboard. Everything is limited to that pharmacy (tenant).
 */
class PharmacyDashboard
{
    public function data(Tenant $tenant): array
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $id = $tenant->id;

        // ---- prescriptions: last 7 days -----------------------------------
        $days = collect(range(6, 0))->map(fn ($i) => $today->copy()->subDays($i));
        $perDay = Prescription::where('tenant_id', $id)->where('prescription_date', '>=', $days->first())
            ->pluck('prescription_date')->countBy(fn ($d) => $d->format('Y-m-d'));

        // ---- chronic refills ----------------------------------------------
        $dueSoon = PatientTreatment::where('tenant_id', $id)
            ->where('refill_enabled', true)
            ->whereNotNull('next_refill_date')
            ->whereDate('next_refill_date', '<=', $today->copy()->addDays(7)->toDateString());

        $upcoming = (clone $dueSoon)->with('patient')->orderBy('next_refill_date')->limit(6)->get();
        $medNames = Medication::whereIn('id', $upcoming->pluck('medication_id'))->pluck('name', 'id');

        // ---- WhatsApp ------------------------------------------------------
        $wa = WhatsAppMessage::where('tenant_id', $id)->where('created_at', '>=', $monthStart)
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        // ---- marketplace ---------------------------------------------------
        $incoming = MarketplaceOrder::where('seller_tenant_id', $id)->where('status', 'pending');

        // ---- drug prices ---------------------------------------------------
        $recentChanges = DrugPrice::whereNotNull('previous_price')->whereNotNull('price_changed_at')
            ->orderByDesc('price_changed_at')->orderByDesc('id')->limit(5)->get();

        $subscription = $tenant->currentSubscription();

        return [
            'patients' => Patient::where('tenant_id', $id)->count(),
            'newPatientsThisMonth' => Patient::where('tenant_id', $id)->where('created_at', '>=', $monthStart)->count(),
            'prescriptionsThisMonth' => Prescription::where('tenant_id', $id)->where('prescription_date', '>=', $monthStart)->count(),
            'prescriptionsToday' => Prescription::where('tenant_id', $id)->whereDate('prescription_date', $today)->count(),
            'dayLabels' => $days->map(fn ($d) => $d->isoFormat('dd'))->all(),
            'daySeries' => $days->map(fn ($d) => (int) ($perDay[$d->format('Y-m-d')] ?? 0))->all(),
            'latestPrescriptions' => Prescription::where('tenant_id', $id)->with('patient')->latest('prescription_date')->limit(5)->get(),

            'refillsDue' => (clone $dueSoon)->count(),
            'refillsOverdue' => (clone $dueSoon)->whereDate('next_refill_date', '<', $today->toDateString())->count(),
            'upcomingRefills' => $upcoming,
            'medNames' => $medNames,

            'waSent' => (int) ($wa['sent'] ?? 0),
            'waFailed' => (int) ($wa['failed'] ?? 0),
            'waPending' => (int) ($wa['pending'] ?? 0),

            'activeListings' => ExpiringListing::where('tenant_id', $id)->where('status', 'active')->count(),
            'incomingPending' => (clone $incoming)->count(),
            'incomingList' => (clone $incoming)->with('buyer')->latest()->limit(5)->get(),
            'myOrdersOpen' => MarketplaceOrder::where('buyer_tenant_id', $id)->whereIn('status', ['pending', 'confirmed'])->count(),

            'missing' => MissingMedication::where('tenant_id', $id)->where('status', 'Missing')->count(),
            'missingOrdered' => MissingMedication::where('tenant_id', $id)->whereIn('status', ['Ordered', 'Being Delivered'])->count(),

            'priceChangesWeek' => DrugPrice::whereNotNull('previous_price')->whereDate('price_changed_at', '>=', $today->copy()->subDays(7)->toDateString())->count(),
            'recentPriceChanges' => $recentChanges,

            'messages' => app(\App\Services\MessageQuota::class)->summary($tenant),

            'subscription' => $subscription,
            'subscriptionState' => $tenant->subscriptionState(),
            'subscriptionDaysLeft' => $subscription?->daysLeft(),
        ];
    }
}
