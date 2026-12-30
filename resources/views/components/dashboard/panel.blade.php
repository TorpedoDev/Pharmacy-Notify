@props(['title', 'href' => null])
<div class="rx-card p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-display text-lg">{{ $title }}</h3>
        @if($href)<a href="{{ $href }}" class="text-xs text-[var(--teal)] hover:underline">{{ __('custom.View all') }}</a>@endif
    </div>
    {{ $slot }}
</div>
