@props(['label', 'value', 'hint' => null, 'tone' => 'teal', 'href' => null, 'trend' => null])
@php
    $tones = ['teal' => 'rgba(20,99,86,0.10)', 'amber' => 'rgba(240,169,59,0.14)', 'coral' => 'rgba(225,87,63,0.12)', 'sage' => 'rgba(94,140,97,0.14)'];
    $bg = $tones[$tone] ?? $tones['teal'];
@endphp
<{{ $href ? 'a href='.$href : 'div' }} class="rx-card px-5 py-5 block {{ $href ? 'hover:shadow-md transition' : '' }}">
    <div class="flex items-center justify-between mb-3">
        <p class="text-xs text-[var(--ink-soft)]">{{ $label }}</p>
        <span class="w-3 h-3 rounded-full" style="background:{{ $bg }};border:2px solid var(--{{ $tone }}, #146356)"></span>
    </div>
    <p class="font-display text-3xl mb-1">{{ $value }}</p>
    @if($trend !== null)
        <p class="text-xs {{ $trend >= 0 ? 'chip-trend-up' : 'chip-trend-down' }}">{{ $trend >= 0 ? '▲' : '▼' }} {{ abs($trend) }}% {{ __('custom.vs last month') }}</p>
    @elseif($hint)
        <p class="text-xs text-[var(--ink-soft)]">{{ $hint }}</p>
    @endif
</{{ $href ? 'a' : 'div' }}>
