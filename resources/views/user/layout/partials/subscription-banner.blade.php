@php
    $bannerTenant = auth('web')->user()?->tenant;
    $bannerSub = $bannerTenant?->currentSubscription();
    $bannerDays = $bannerSub?->daysLeft();
    $onBilling = request()->routeIs('billing.*');
    $showBanner = $bannerSub && ! $onBilling && ($bannerSub->is_trial || $bannerDays <= config('billing.warning_days'));
@endphp

@if (session('success') && ! $onBilling)
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
        {{ session('success') }}
    </div>
@endif

@if ($showBanner)
    <div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
        <p>
            @if ($bannerSub->is_trial)
                <strong>{{ __('custom.Free trial') }}:</strong>
                {{ __('custom.:days days left in your free trial', ['days' => $bannerDays]) }}
            @else
                <strong>{{ __('custom.Subscription') }}:</strong>
                {{ __('custom.:days days left in your subscription', ['days' => $bannerDays]) }}
            @endif
        </p>
        <a href="{{ route('billing.index') }}"
           class="inline-flex items-center justify-center rounded-lg bg-[#146356] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#1C8272]">
            {{ __('custom.Subscribe now') }}
        </a>
    </div>
@endif
