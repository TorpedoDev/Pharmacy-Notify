@extends("user.layout.user")
@section("title" , __("custom.Drug Prices"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Drug Prices") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Drug Prices") }}</h1>
    <p class="mt-1 text-sm text-slate-500">
        @if ($lastUpdate)
            {{ __("custom.Last update") }}: <strong>{{ $lastUpdate->created_at->format('Y-m-d H:i') }}</strong>
            · {{ __("custom.:n price changes", ['n' => $lastUpdate->changed]) }}
        @else
            {{ __("custom.No price updates yet") }}
        @endif
    </p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
        <input name="search" type="text" value="{{ request('search') }}"
               placeholder="{{ __("custom.Search by drug name...") }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#146356] focus:ring-4 focus:ring-indigo-100 md:max-w-sm">
        <div class="flex gap-2">
            <select name="filter" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none">
                <option value="">{{ __("custom.All drugs") }}</option>
                <option value="changed" @selected(request('filter') === 'changed')>{{ __("custom.Price changed") }}</option>
                <option value="increase" @selected(request('filter') === 'increase')>{{ __("custom.Price increased") }}</option>
                <option value="decrease" @selected(request('filter') === 'decrease')>{{ __("custom.Price decreased") }}</option>
            </select>
            <button class="rounded-lg bg-[#146356] px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90">{{ __("custom.Search") }}</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-start text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-start">{{ __("custom.Drug") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Old price") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.New price") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Change") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Change date") }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prices as $p)
                    @php
                        $pct = $p->changePercent();
                        $up = $p->previous_price !== null && $p->current_price > $p->previous_price;
                    @endphp
                    <tr class="border-t border-slate-100">
                        <td class="px-6 py-3">
                            <p class="font-semibold text-slate-900" dir="ltr">{{ $p->name }}</p>
                            @if ($p->name_ar) <p class="text-xs text-slate-500">{{ $p->name_ar }}</p> @endif
                        </td>
                        <td class="px-6 py-3 text-slate-500">{{ $p->previous_price !== null ? number_format($p->previous_price, 2) : '—' }}</td>
                        <td class="px-6 py-3 font-bold text-slate-900">{{ number_format($p->current_price, 2) }}</td>
                        <td class="px-6 py-3">
                            @if ($pct !== null)
                                <span class="rounded-full border px-2.5 py-1 text-xs font-semibold {{ $up ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}" dir="ltr">
                                    {{ $up ? '▲' : '▼' }} {{ abs($pct) }}%
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-3 text-slate-600">{{ $p->price_changed_at?->format('Y-m-d') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">{{ __("custom.No drugs found") }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($prices->hasPages())
        <div class="border-t border-slate-200 px-6 py-4">{{ $prices->links() }}</div>
    @endif
</div>

@endsection
