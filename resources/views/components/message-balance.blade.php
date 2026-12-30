@props(['messages'])
@php
    $unlimited = $messages['unlimited'];
    $percent = $messages['percent_used'] ?? 0;
    $color = $messages['total_remaining'] === 0 ? 'var(--coral, #E1573F)' : ($messages['low'] ? 'var(--amber, #F0A93B)' : 'var(--teal, #146356)');
@endphp
<div>
    @if ($unlimited)
        <p class="text-sm text-slate-600">{{ __('custom.Your plan includes unlimited WhatsApp messages.') }}</p>
    @else
        <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2 text-sm">
            <span class="font-semibold text-slate-800">
                {{ $messages['is_trial'] ? __('custom.Free trial messages') : __('custom.Plan messages this month') }}:
                {{ $messages['used'] }} / {{ $messages['limit'] }}
            </span>
            @if ($messages['cycle_ends_at'])
                <span class="text-xs text-slate-500">{{ __('custom.Renews on') }} {{ $messages['cycle_ends_at']->format('Y-m-d') }}</span>
            @endif
        </div>
        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100" dir="ltr">
            <div class="h-full rounded-full" style="width:{{ $percent }}%;background:{{ $color }}"></div>
        </div>
        <p class="mt-2 text-xs text-slate-500">
            {{ __('custom.Extra credit') }}: <b>{{ $messages['credits'] }}</b>
            · {{ __('custom.Total remaining') }}: <b>{{ $messages['total_remaining'] }}</b>
        </p>
    @endif
</div>
