@extends("admin.layout.admin")
@section("title" , __("custom.Backups"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Backups") }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Backups") }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            @if ($autoEnabled)
                {{ __("custom.A backup runs automatically every day at :time and the last :days days are kept.", ['time' => $autoTime, 'days' => $keepDays]) }}
            @else
                {{ __("custom.Automatic backups are turned off.") }}
            @endif
        </p>
    </div>

    <form method="POST" action="{{ route('admin.backups.store') }}">
        @csrf
        <button type="submit" class="rounded-lg bg-[#146356] px-5 py-2.5 text-sm font-semibold text-white hover:brightness-110">{{ __("custom.Create backup now") }}</button>
    </form>
</div>

@if(session('success'))
    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ session('error') }}</div>
@endif

<div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
    {{ __("custom.A backup contains all the data of the system. Keep it private and copy it to another place outside the server from time to time.") }}
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-4 text-start font-semibold">{{ __("custom.File") }}</th>
                    <th class="px-6 py-4 text-start font-semibold">{{ __("custom.Date") }}</th>
                    <th class="px-6 py-4 text-start font-semibold">{{ __("custom.Size") }}</th>
                    <th class="px-6 py-4 text-end font-semibold">{{ __("custom.Actions") }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($backups as $backup)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-800" dir="ltr">{{ $backup['name'] }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ $backup['created_at']->format('Y-m-d H:i') }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-slate-600" dir="ltr">{{ number_format($backup['size'] / 1048576, 2) }} MB</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.backups.download', $backup['name']) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#146356] hover:text-[#146356]">{{ __("custom.Download") }}</a>
                                <form method="POST" action="{{ route('admin.backups.destroy', $backup['name']) }}" onsubmit="return confirm('{{ __("custom.Delete this backup?") }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">{{ __("custom.Delete") }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-12 text-center text-slate-500">{{ __("custom.No backups yet") }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
