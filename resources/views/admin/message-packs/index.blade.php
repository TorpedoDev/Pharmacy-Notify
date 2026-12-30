@extends("admin.layout.admin")
@section("title" , __("custom.Message packs"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Message packs") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Message packs") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Extra WhatsApp messages a pharmacy can buy when its plan quota is not enough.") }}</p>
</div>

@php
    $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100';
    $btn = 'rounded-lg bg-[#146356] px-4 py-2.5 text-sm font-medium text-white hover:brightness-110';
@endphp

{{-- add --}}
<form method="POST" action="{{ route('admin.message-packs.store') }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    @csrf
    <h2 class="mb-4 font-semibold text-slate-900">{{ __("custom.Add message pack") }}</h2>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Pack name") }}</label>
            <input type="text" name="name" value="{{ old('name') }}" class="{{ $input }}" placeholder="500">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Messages") }}</label>
            <input type="number" min="1" name="messages" value="{{ old('messages') }}" class="{{ $input }}" placeholder="500">
            @error('messages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Price") }}</label>
            <input type="number" min="0" step="0.01" name="price" value="{{ old('price') }}" class="{{ $input }}">
            @error('price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __("custom.Valid for (months)") }}</label>
            <input type="number" min="1" name="validity_months" value="{{ old('validity_months', 12) }}" class="{{ $input }}" placeholder="{{ __('custom.Never expires') }}">
        </div>
        <div class="flex items-end"><button type="submit" class="{{ $btn }} w-full">{{ __("custom.Add") }}</button></div>
    </div>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-start text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-start">{{ __("custom.Pack name") }}</th>
                    <th class="px-4 py-3 text-start">{{ __("custom.Messages") }}</th>
                    <th class="px-4 py-3 text-start">{{ __("custom.Price") }}</th>
                    <th class="px-4 py-3 text-start">{{ __("custom.Valid for (months)") }}</th>
                    <th class="px-4 py-3 text-start">{{ __("custom.Active") }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($packs as $pack)
                    <tr>
                        <td class="px-4 py-3"><input form="pack-{{ $pack->id }}" type="text" name="name" value="{{ $pack->name }}" class="{{ $input }}"></td>
                        <td class="px-4 py-3"><input form="pack-{{ $pack->id }}" type="number" min="1" name="messages" value="{{ $pack->messages }}" class="{{ $input }}"></td>
                        <td class="px-4 py-3"><input form="pack-{{ $pack->id }}" type="number" min="0" step="0.01" name="price" value="{{ $pack->price }}" class="{{ $input }}"></td>
                        <td class="px-4 py-3"><input form="pack-{{ $pack->id }}" type="number" min="1" name="validity_months" value="{{ $pack->validity_months }}" class="{{ $input }}" placeholder="{{ __('custom.Never expires') }}"></td>
                        <td class="px-4 py-3"><input form="pack-{{ $pack->id }}" type="checkbox" name="is_active" value="1" @checked($pack->is_active) class="h-4 w-4"></td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <button form="pack-{{ $pack->id }}" type="submit" class="{{ $btn }}">{{ __("custom.Save Changes") }}</button>
                            <form method="POST" action="{{ route('admin.message-packs.destroy', $pack) }}" class="inline" onsubmit="return confirm('{{ __('custom.Delete this message pack?') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2.5 text-sm text-red-600 hover:bg-red-50">{{ __("custom.Delete") }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __("custom.No message packs yet") }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($packs as $pack)
    <form method="POST" action="{{ route('admin.message-packs.update', $pack) }}" id="pack-{{ $pack->id }}" class="hidden">
        @csrf @method('PUT')
    </form>
@endforeach
@endsection
