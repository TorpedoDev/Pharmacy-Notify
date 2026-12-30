@extends("admin.layout.admin")
@section("title" , __("custom.Drug Prices"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Drug Prices") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Drug Prices") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Upload the daily price file. Pharmacies see the new prices and what changed right away.") }}</p>
</div>

@if (session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif

@if (session('import_errors'))
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        @foreach (session('import_errors') as $err)
            <p>{{ $err }}</p>
        @endforeach
    </div>
@endif

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.drug-prices.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4 md:flex-row md:items-end">
        @csrf
        <div class="flex-1">
            <label for="file" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __("custom.Price file (.xlsx or .csv)") }}</label>
            <input id="file" name="file" type="file" accept=".xlsx,.csv" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm">
            @error('file') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <button class="rounded-lg bg-[#146356] px-6 py-2.5 text-sm font-semibold text-white hover:opacity-90">{{ __("custom.Upload and update prices") }}</button>
    </form>
    <p class="mt-4 text-xs leading-6 text-slate-500">
        {{ __("custom.The file needs these column headers: الدواء، السعر الجديد، السعر القديم، تاريخ الزيادة. A drug already in the list is matched by its English name (first line of the drug cell), so only changed prices are updated.") }}
        · {{ __("custom.Drugs in the list") }}: <strong>{{ number_format($totalDrugs) }}</strong>
    </p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-4">
        <h2 class="font-bold text-slate-900">{{ __("custom.Previous updates") }}</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-start text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-start">{{ __("custom.Date") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.File") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Added") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Price changes") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Unchanged") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Skipped") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.By") }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($updates as $u)
                    <tr class="border-t border-slate-100">
                        <td class="px-6 py-3 text-slate-700">{{ $u->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-6 py-3 text-slate-900">{{ $u->file_name }}</td>
                        <td class="px-6 py-3">{{ $u->added }}</td>
                        <td class="px-6 py-3 font-semibold text-indigo-700">{{ $u->changed }}</td>
                        <td class="px-6 py-3">{{ $u->unchanged }}</td>
                        <td class="px-6 py-3">{{ $u->skipped }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $u->admin?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">{{ __("custom.No updates yet") }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
