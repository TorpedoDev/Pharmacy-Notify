@extends("admin.layout.admin")
@section("title" , __("custom.Message balance"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('admin.tenants.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Tenants") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ $tenant->name }}</li>
    </ol>
</nav>

<h1 class="mb-6 text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Message balance") }} — {{ $tenant->name }}</h1>

<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">{{ __("custom.Plan quota this month") }}</p>
        <p class="mt-1 text-2xl font-bold">{{ $summary['unlimited'] ? __('custom.Unlimited') : $summary['used'].' / '.$summary['limit'] }}</p>
        @if($summary['is_trial'])<p class="text-xs text-amber-600">{{ __("custom.Free trial") }}</p>@endif
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">{{ __("custom.Extra credit") }}</p>
        <p class="mt-1 text-2xl font-bold">{{ $summary['credits'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">{{ __("custom.Total remaining") }}</p>
        <p class="mt-1 text-2xl font-bold">{{ $summary['total_remaining'] ?? __('custom.Unlimited') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs text-slate-500">{{ __("custom.Messages sent this month") }}</p>
        <p class="mt-1 text-2xl font-bold">{{ $sentThisMonth }}</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.tenants.messages.grant', $tenant) }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    @csrf
    <h2 class="mb-4 font-semibold text-slate-900">{{ __("custom.Gift messages") }}</h2>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Messages") }}</label>
            <input type="number" min="1" name="messages" value="{{ old('messages') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            @error('messages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Valid for (months)") }}</label>
            <input type="number" min="1" name="validity_months" value="{{ old('validity_months') }}" placeholder="{{ __('custom.Never expires') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Note") }}</label>
            <input type="text" name="note" value="{{ old('note') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div class="flex items-end"><button type="submit" class="w-full rounded-lg bg-[#146356] px-4 py-2.5 text-sm font-medium text-white hover:brightness-110">{{ __("custom.Add") }}</button></div>
    </div>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-start text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3 text-start">{{ __("custom.Source") }}</th>
                <th class="px-4 py-3 text-start">{{ __("custom.Messages") }}</th>
                <th class="px-4 py-3 text-start">{{ __("custom.Remaining") }}</th>
                <th class="px-4 py-3 text-start">{{ __("custom.Expires") }}</th>
                <th class="px-4 py-3 text-start">{{ __("custom.Note") }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($credits as $credit)
                <tr>
                    <td class="px-4 py-3">{{ $credit->source === 'gift' ? __('custom.Gift') : __('custom.Purchase').($credit->pack ? ' — '.$credit->pack->name : '') }}</td>
                    <td class="px-4 py-3">{{ $credit->total }}</td>
                    <td class="px-4 py-3 font-semibold">{{ $credit->remaining }}</td>
                    <td class="px-4 py-3">{{ $credit->expires_at?->format('Y-m-d') ?? __('custom.Never expires') }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $credit->note }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">{{ __("custom.No credits yet") }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
