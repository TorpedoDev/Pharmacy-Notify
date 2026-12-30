@extends('user.layout.user')
@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? __('custom.Good morning') : ($hour < 18 ? __('custom.Good afternoon') : __('custom.Good evening'));
    $user = auth('web')->user();
@endphp

<div class="flex flex-wrap items-end justify-between gap-4 mb-8">
    <div>
        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[var(--ink-soft)] mb-1">{{ now()->isoFormat('dddd, D MMMM YYYY') }}</p>
        <h1 class="font-display text-3xl">{{ $greeting }} <bdi>{{ $user->name }}</bdi></h1>
    </div>
    <a href="{{ route('prescriptions.create') }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium text-white" style="background:var(--ink)">
        + {{ __('custom.New prescription') }}
    </a>
</div>

{{-- subscription banner --}}
@if($d['subscriptionState'] === 'trial' || $d['subscriptionState'] === 'active')
    @if(($d['subscriptionDaysLeft'] ?? 99) <= 7)
        <a href="{{ route('billing.index') }}" class="rx-card p-4 mb-6 flex justify-between items-center" style="border-color:var(--amber)">
            <span class="text-sm">{{ $d['subscriptionState'] === 'trial' ? __('custom.Your trial ends in :days days', ['days' => $d['subscriptionDaysLeft']]) : __('custom.Your subscription ends in :days days', ['days' => $d['subscriptionDaysLeft']]) }}</span>
            <span class="text-xs text-[var(--teal)]">{{ __('custom.Manage billing') }}</span>
        </a>
    @endif
@endif

{{-- message balance warning --}}
@if(($d['messages']['low'] ?? false))
    <a href="{{ route('billing.index') }}" class="rx-card p-4 mb-6 flex justify-between items-center" style="border-color:{{ $d['messages']['total_remaining'] === 0 ? 'var(--coral)' : 'var(--amber)' }}">
        <span class="text-sm">{{ $d['messages']['total_remaining'] === 0 ? __('custom.Your WhatsApp messages are finished, messages will not be sent') : __('custom.Your WhatsApp messages are almost finished') }}</span>
        <span class="text-xs text-[var(--teal)]">{{ __('custom.Buy a message pack') }}</span>
    </a>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <x-dashboard.stat :label="__('custom.Prescriptions today')" :value="$d['prescriptionsToday']" :hint="__('custom.This month').': '.$d['prescriptionsThisMonth']" :href="route('prescriptions.index')" />
    <x-dashboard.stat :label="__('custom.Patients')" :value="$d['patients']" tone="amber" :hint="'+'.$d['newPatientsThisMonth'].' '.__('custom.this month')" :href="route('patients.index')" />
    <x-dashboard.stat :label="__('custom.Refills due in 7 days')" :value="$d['refillsDue']" tone="coral" :hint="__('custom.Overdue').': '.$d['refillsOverdue']" />
    <x-dashboard.stat :label="__('custom.Missing medications')" :value="$d['missing']" tone="sage" :hint="__('custom.Ordered / on the way').': '.$d['missingOrdered']" :href="route('missingmedications.index')" />
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
    <div class="xl:col-span-2">
        <x-dashboard.panel :title="__('custom.Prescriptions (last 7 days)')">
            <x-dashboard.bars :labels="$d['dayLabels']" :series="$d['daySeries']" />
        </x-dashboard.panel>
    </div>
    <x-dashboard.panel :title="__('custom.WhatsApp messages this month')" :href="route('whatsapp-session.index')">
        <div class="mb-4"><x-message-balance :messages="$d['messages']" /></div>
        <x-dashboard.donut :items="[
            ['label' => __('custom.Sent'), 'value' => $d['waSent'], 'color' => '#146356'],
            ['label' => __('custom.Pending'), 'value' => $d['waPending'], 'color' => '#F0A93B'],
            ['label' => __('custom.Failed'), 'value' => $d['waFailed'], 'color' => '#E1573F'],
        ]" />
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
    <x-dashboard.panel :title="__('custom.Upcoming refills')">
        @forelse($d['upcomingRefills'] as $t)
            @php $due = \Illuminate\Support\Carbon::parse($t->next_refill_date); @endphp
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $t->patient?->name }} <span class="text-[var(--ink-soft)]">· {{ $d['medNames'][$t->medication_id] ?? '' }}</span></span>
                <span class="flex items-center gap-3">
                    <span class="{{ $due->isPast() && !$due->isToday() ? 'text-[var(--coral)]' : '' }}">{{ $due->format('Y-m-d') }}</span>
                    <form method="POST" action="{{ route('treatments.renew', $t) }}" onsubmit="return confirm('{{ __('custom.Mark this refill as renewed?') }}')">
                        @csrf
                        <button type="submit" class="badge" style="cursor:pointer">{{ __('custom.Renewed') }}</button>
                    </form>
                </span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Latest prescriptions')" :href="route('prescriptions.index')">
        @forelse($d['latestPrescriptions'] as $p)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $p->prescription_name }} <span class="text-[var(--ink-soft)]">· {{ $p->patient?->name }}</span></span>
                <span>{{ $p->prescription_date?->format('Y-m-d') }}</span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Incoming marketplace orders')" :href="route('marketplace-orders.index')">
        @forelse($d['incomingList'] as $o)
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ $o->buyer?->name }} <span class="text-[var(--ink-soft)]">· {{ $o->medication_name }} ×{{ $o->quantity }}</span></span>
                <b>{{ number_format($o->total_price, 0) }} {{ __('custom.EGP') }}</b>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>

    <x-dashboard.panel :title="__('custom.Recent price changes')" :href="route('drug-prices.index')">
        @forelse($d['recentPriceChanges'] as $p)
            @php $up = $p->current_price > $p->previous_price; @endphp
            <div class="flex justify-between py-2 border-b border-[var(--line)] text-sm last:border-0">
                <span>{{ app()->getLocale() === 'ar' && $p->name_ar ? $p->name_ar : $p->name }}</span>
                <span class="{{ $up ? 'chip-trend-down' : 'chip-trend-up' }}">{{ $p->previous_price }} → {{ $p->current_price }}</span>
            </div>
        @empty
            <p class="text-sm text-[var(--ink-soft)]">{{ __('custom.Nothing to show') }}</p>
        @endforelse
    </x-dashboard.panel>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <x-dashboard.stat :label="__('custom.My active listings')" :value="$d['activeListings']" :href="route('listings.index')" />
    <x-dashboard.stat :label="__('custom.Orders waiting for me')" :value="$d['incomingPending']" tone="amber" :href="route('marketplace-orders.index')" />
    <x-dashboard.stat :label="__('custom.My open orders')" :value="$d['myOrdersOpen']" tone="sage" :href="route('marketplace-orders.index')" :hint="__('custom.Price changes this week').': '.$d['priceChangesWeek']" />
</div>
@endsection
