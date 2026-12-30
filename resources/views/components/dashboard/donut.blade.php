@props(['items'])
@php
    $total = max(1, collect($items)->sum('value'));
    $acc = 0; $stops = [];
    foreach ($items as $it) { $from = $acc; $acc += $it['value'] / $total * 100; $stops[] = "{$it['color']} {$from}% {$acc}%"; }
    if (collect($items)->sum('value') == 0) $stops = ['#e5e7eb 0% 100%'];
@endphp
<div class="flex items-center gap-6 flex-wrap">
    <div class="w-32 h-32 rounded-full shrink-0" style="background:conic-gradient({{ implode(',', $stops) }});-webkit-mask:radial-gradient(circle 38px,transparent 97%,#000 100%);mask:radial-gradient(circle 38px,transparent 97%,#000 100%)"></div>
    <ul class="space-y-2 text-sm">
        @foreach($items as $it)
            <li class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:{{ $it['color'] }}"></span>{{ $it['label'] }} <b class="ms-1">{{ $it['value'] }}</b></li>
        @endforeach
    </ul>
</div>
