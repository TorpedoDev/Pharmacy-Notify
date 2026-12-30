@props(['status'])

@php
    $styles = [
        'pending'   => ['bg-amber-50 text-amber-700', 'bg-amber-500'],
        'confirmed' => ['bg-blue-50 text-blue-700', 'bg-blue-500'],
        'delivered' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'rejected'  => ['bg-red-50 text-red-700', 'bg-red-500'],
        'cancelled' => ['bg-slate-100 text-slate-600', 'bg-slate-400'],
        // listing statuses
        'active'    => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'sold_out'  => ['bg-slate-100 text-slate-600', 'bg-slate-400'],
        // subscription payment statuses
        'approved'  => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
    ];
    [$badge, $dot] = $styles[$status] ?? $styles['cancelled'];
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ __('custom.status_' . $status) }}
</span>
