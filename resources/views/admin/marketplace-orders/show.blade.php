@extends("admin.layout.admin")
@section("title" , __("custom.Order details"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('admin.marketplace-orders.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Marketplace Orders") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">#{{ $order->id }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Order details") }} #{{ $order->id }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __("custom.Orders are managed by the pharmacies only.") }}</p>
    </div>
    <x-order-status-badge :status="$order->status" />
</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">{{ __("custom.Order") }}</h2>
        <dl class="space-y-3 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Medication") }}</dt><dd class="font-semibold text-slate-900">{{ $order->medication_name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Expiry Date") }}</dt><dd>{{ $order->expiry_date->format('Y-m-d') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Unit price") }}</dt><dd>{{ number_format($order->unit_price, 2) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Quantity") }}</dt><dd>{{ $order->quantity }}</dd></div>
            <div class="flex justify-between gap-4 border-t border-slate-100 pt-3"><dt class="text-slate-500">{{ __("custom.Total") }}</dt><dd class="font-semibold text-[#146356]">{{ number_format($order->total_price, 2) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Status") }}</dt><dd><x-order-status-badge :status="$order->status" /></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Date") }}</dt><dd>{{ $order->created_at->format('Y-m-d H:i') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Last update") }}</dt><dd>{{ $order->updated_at->format('Y-m-d H:i') }}</dd></div>
            @if ($order->orderedBy)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ __("custom.Ordered by") }}</dt><dd>{{ $order->orderedBy->name }}</dd></div>
            @endif
        </dl>

        @if ($order->note)
            <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                <p class="mb-1 text-xs font-semibold text-slate-500">{{ __("custom.Note") }}</p>
                {{ $order->note }}
            </div>
        @endif
    </div>

    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold text-slate-900">{{ __("custom.Buyer") }}</h2>
            @if ($order->buyer)<x-tenant-contact :tenant="$order->buyer" />@endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold text-slate-900">{{ __("custom.Seller") }}</h2>
            @if ($order->seller)<x-tenant-contact :tenant="$order->seller" />@endif
        </div>
    </div>
</div>

<div class="mt-6">
    <a href="{{ route('admin.marketplace-orders.index') }}" class="text-sm font-semibold text-[#146356] hover:underline">← {{ __("custom.Back to orders") }}</a>
</div>

@endsection
