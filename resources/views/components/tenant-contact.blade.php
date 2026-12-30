@props(['tenant'])

{{-- Contact card of the other pharmacy in a marketplace order --}}
<div class="min-w-[200px] space-y-0.5 text-xs">
    <p class="text-sm font-semibold text-slate-900">{{ $tenant->name }}</p>

    @if ($tenant->purchasing_manager_name)
        <p class="text-slate-600">{{ __('custom.Purchasing Manager') }}: {{ $tenant->purchasing_manager_name }}</p>
    @endif

    <p class="text-slate-600">
        {{ __('custom.Phone') }}:
        <a href="tel:{{ $tenant->phone }}" dir="ltr" class="font-semibold text-[#146356] hover:underline">{{ $tenant->phone }}</a>
    </p>

    @if ($tenant->whatsappLink())
        <p class="text-slate-600">
            {{ __('custom.WhatsApp') }}:
            <a href="{{ $tenant->whatsappLink() }}" target="_blank" rel="noopener" class="font-semibold text-emerald-700 hover:underline">{{ __('custom.Contact on WhatsApp') }}</a>
        </p>
    @endif

    @if ($tenant->addressLabel())
        <p class="text-slate-500">{{ $tenant->addressLabel() }}</p>
    @endif
</div>
