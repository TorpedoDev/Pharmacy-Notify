@extends('admin.layout.admin')
@section('content')
@php
    $money = fn ($v) => number_format($v, 0).' '.__('custom.EGP');
    $statusLabel = fn ($s) => __('custom.status_'.$s);
@endphp

<div class="mb-8">
    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[var(--ink-soft)] mb-1">{{ now()->isoFormat('dddd, D MMMM YYYY') }}</p>
    <h1 class="font-display text-3xl">{{ __('custom.Admin dashboard') }}</h1>
</div>

{{-- needs attention --}}
@if($d['pendingPayments'] || $d['pendingOrders'] || $d['endingSoonCount'])
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    @if($d['pendingPayments'])
        <a href="{{ route('admin.payments.index') }}" class="rx-card p-4 flex items-center justify-between" style="border-color:var(--amber)">
            <span class="text-sm">{{ __('custom.Payments awaiting review') }}</span><b class="font-display text-2xl">{{ $d['pendingPayments'] }}</b>
        </a>
    @endif
    @if($d['pendingOrders'])
        <a href="{{ route('admin.marketplace-orders.index') }}" class="rx-card p-4 flex items-center justify-between" style="border-color:var(--amber)">
            <span class="text-sm">{{ __('custom.Pending marketplace orders') }}</span><b class="font-display text-2xl">{{ $d['pendingOrders'] }}</b>
        </a>
    @endif
    @if($d['endingSoonCount'])
        <div class="rx-card p-4 flex items-center justify-between" style="border-color:var(--coral)">
            <span class="text-sm">{{ __('custom.Subscriptions ending within 7 days') }}</span><b class="font-display text-2xl">{{ $d['endingSoonCount'] }}</b>
        </div>
    @endif
</div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <x-dashboard.stat :label="__('custom.Pharmacies')" :value="$d['totalTenants']" :hint="'+'.$d['newTenantsThisMonth'].' '.__('custom.this month')" />
    <x-dashboard.stat :label="__('custom.Active subscriptions')" :value="$d['active']" tone="sage" :hint="__('custom.Trial').': '.$d['trial'].' · '.__('custom.Paid').': '.$d['paid']" />
    <x-dashboard.stat :label="__('custom.Revenue this month')" :value="$money($d['revenueThisMonth'])" tone="amber" :trend="$d['revenueChange']" :hint="__('custom.Approved payments')" />
    <x-dashboard.stat :label="__('custom.Marketplace orders today')" :value="$d['ordersToday']" tone="coral" :href="route('admin.marketplace-orders.index')" :hint="__('custom.Pending').': '.$d['pendingOrders']" />
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
    <x-dashboard.panel :title="__('custom.New pharmacies (6 months)')">
        <x-dashboard.bars :labels="$d['monthLabels']" :series="$d['signupSeries']" />
    </x-dashboard.panel>
    <x-dashboard.panel :title="__('custom.Revenue (6 months)')">
        <x-dashboard.bars :labels="$d['monthLabels']" :series="$d['revenueSeries']" color="var(--amber)" />
    </x-dashboard.panel>
    <x-dashboard.panel :title="__('custom.Subscription status')">
        <x-dashboard.donut :items="[
            ['label' => __('custom.Paid'), 'value' => $d['paid'], 'color' => '#146356'],
            ['label' => __('custom.Trial'), 'value' => $d['trial'], 'color' => '#F0A93B'],
            ['label' => __('custom.Expired'), 'value' => $d['expired'], 'color' => '#E1573F'],
            ['label' => __('custom.No subscription'), 'value' => $d['none'], 'color' => '#9CA3AF'],
        ]" />
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
    <x-dashboard.panel :title="__('custom.Pending payments')" :href="route('admin.payments.index')">
        @forelse($d['pendingPaymentsList'] as $p)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $p->tenant?->name }} <span class="text-[var(--ink-soft)]">· {{ $p->plan?->name }}</span></span>
                <b>{{ $money($p->amount) }}</b>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Subscriptions ending soon')">
        @forelse($d['endingSoon'] as $s)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $s->tenant?->name }} <span class="text-[var(--ink-soft)]">· {{ $s->is_trial ? __('custom.Trial') : $s->plan?->name }}</span></span>
                <span>{{ $s->end_at->format('Y-m-d') }}</span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Latest marketplace orders')" :href="route('admin.marketplace-orders.index')">
        @forelse($d['latestOrders'] as $o)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $o->buyer?->name }} ← {{ $o->seller?->name }} <span class="text-[var(--ink-soft)]">· {{ $o->medication_name }}</span></span>
                <span class="badge">{{ $statusLabel($o->status) }}</span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Latest pharmacies')">
        @forelse($d['latestTenants'] as $t)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $t->name }} <span class="text-[var(--ink-soft)]">· {{ $t->governorate }}</span></span>
                <span>{{ $t->created_at->format('Y-m-d') }}</span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
    @foreach($d['plans'] as $plan)
        <x-dashboard.stat :label="__('custom.Plan').': '.$plan['name']" :value="$plan['count']" :hint="__('custom.active subscribers')" />
    @endforeach
    <x-dashboard.stat :label="__('custom.Shared medications')" :value="$d['sharedMedications']" :href="route('admin.medications.index')" />
    <x-dashboard.stat :label="__('custom.Drug prices')" :value="$d['drugPrices']" :href="route('admin.drug-prices.index')"
        :hint="$d['lastPriceUpdate'] ? __('custom.Last update').': '.$d['lastPriceUpdate']->format('Y-m-d') : __('custom.No updates yet')" />
</div>
@endsection
