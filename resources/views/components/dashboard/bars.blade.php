@props(['labels', 'series', 'color' => 'var(--teal)', 'format' => null])
@php $max = max(1, max($series ?: [0])); @endphp
<div class="flex items-end gap-3 h-40" dir="ltr">
    @foreach($series as $i => $v)
        <div class="flex-1 flex flex-col items-center justify-end h-full">
            <span class="text-[11px] text-[var(--ink-soft)] mb-1">{{ $format ? $format($v) : $v }}</span>
            <div class="w-full rounded-t-md" style="height:{{ max(2, $v / $max * 100) }}%;background:{{ $color }};min-height:2px"></div>
            <span class="text-[11px] text-[var(--ink-faint)] mt-1">{{ $labels[$i] ?? '' }}</span>
        </div>
    @endforeach
</div>
