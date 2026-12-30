@extends("admin.layout.admin")
@section("title" , __("custom.Shared Medications"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Shared Medications") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Shared Medications") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Medications you add here appear in every pharmacy when it writes a prescription.") }}</p>
</div>

@if (session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if (session('import_errors'))
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        @foreach (session('import_errors') as $err)
            <p>{{ $err }}</p>
        @endforeach
    </div>
@endif

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.medications.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4 md:flex-row md:items-end">
        @csrf
        <div class="flex-1">
            <label for="file" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __("custom.Medications file (.xlsx or .csv)") }}</label>
            <input id="file" name="file" type="file" accept=".xlsx,.csv" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm">
            @error('file') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <button class="rounded-lg bg-[#146356] px-6 py-2.5 text-sm font-semibold text-white hover:opacity-90">{{ __("custom.Upload and add") }}</button>
    </form>
    <p class="mt-4 text-xs leading-6 text-slate-500">
        {{ __("custom.The file needs a column titled: اسم الدواء (the medication name). Names that already exist in the shared list are skipped, so the same file can be uploaded again safely.") }}
        <a href="{{ route('admin.medications.template') }}" class="font-semibold text-[#146356] hover:underline">{{ __("custom.Download sample file") }}</a>
        · {{ __("custom.Medications in the shared list") }}: <strong>{{ number_format($total) }}</strong>
    </p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
        <h2 class="font-bold text-slate-900">{{ __("custom.Shared Medications") }}</h2>
        <form method="GET" class="flex gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="{{ __('custom.Search...') }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __("custom.Search") }}</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-start text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-start">#</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Name") }}</th>
                    <th class="px-6 py-3 text-start">{{ __("custom.Date") }}</th>
                    <th class="px-6 py-3 text-end">{{ __("custom.Actions") }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($medications as $m)
                    <tr class="border-t border-slate-100">
                        <td class="px-6 py-3 text-slate-500">{{ $m->id }}</td>
                        <td class="px-6 py-3 font-medium text-slate-900">{{ $m->name }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $m->created_at->format('Y-m-d') }}</td>
                        <td class="px-6 py-3 text-end">
                            <form method="POST" action="{{ route('admin.medications.destroy', $m) }}"
                                  onsubmit="return confirm(@json(__('custom.Delete this medication?')))">
                                @csrf @method('DELETE')
                                <button class="text-sm font-semibold text-red-600 hover:underline">{{ __("custom.Delete") }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">{{ __("custom.No medications yet") }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($medications->hasPages())
        <div class="border-t border-slate-200 px-6 py-4">{{ $medications->links() }}</div>
    @endif
</div>

@endsection
