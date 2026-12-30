@extends("user.layout.user")
@section("title" , __("custom.Import from Excel"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('listings.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.My Listings") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Import from Excel") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Import from Excel") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Add many medications to the marketplace at once from one Excel or CSV file.") }}</p>
</div>

@if (session('import_result'))
    @php $r = session('import_result'); @endphp
    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
        <p class="font-bold text-emerald-900">{{ __("custom.Import finished") }}</p>
        <p class="mt-1 text-sm text-emerald-800">
            {{ __("custom.:added added, :updated updated, :unchanged unchanged, :skipped skipped", ['added' => $r['added'], 'updated' => $r['updated'], 'unchanged' => $r['unchanged'], 'skipped' => $r['skipped']]) }}
        </p>
        @if ($r['errors'])
            <ul class="mt-3 list-disc ps-5 text-sm text-amber-800">
                @foreach ($r['errors'] as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('listings.index') }}" class="mt-3 inline-block text-sm font-semibold text-[#146356] hover:underline">{{ __("custom.Go to my listings") }}</a>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">{{ __("custom.File format") }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ __("custom.The first row must contain these column titles (any order):") }}</p>
        <ul class="mt-3 space-y-1 text-sm text-slate-700">
            <li><strong>{{ __("custom.Medication name") }}</strong></li>
            <li><strong>{{ __("custom.Expiry date") }}</strong> <span class="text-slate-400">— 31-12-2026 / 12/2026</span></li>
            <li><strong>{{ __("custom.Price") }}</strong></li>
            <li><strong>{{ __("custom.Available quantity") }}</strong></li>
        </ul>
        <p class="mt-4 text-sm text-slate-500">{{ __("custom.A medication you already offer with the same expiry date is updated (price and quantity) instead of added twice.") }}</p>
        <a href="{{ route('listings.template') }}" class="mt-4 inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            {{ __("custom.Download sample file") }}
        </a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ route('listings.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-bold text-slate-900">{{ __("custom.Upload file") }}</h2>

                @error('file')
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $message }}</div>
                @enderror

                <input type="file" name="file" accept=".xlsx,.csv" required
                       class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700">
                <p class="text-xs text-slate-400">.xlsx / .csv — {{ __("custom.max 1000 rows") }}</p>
            </div>
            <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="submit" class="submitbtn inline-flex items-center rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    {{ __("custom.Import") }}
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
