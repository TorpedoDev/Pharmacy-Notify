@extends("admin.layout.admin")
@section("title" , __("custom.Payment settings"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Payment settings") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Payment settings") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.The InstaPay details pharmacies see when they pay for a plan or a message pack.") }}</p>
</div>

@if(session('success'))
    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
@endif

@php $input = 'w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100'; @endphp

<form method="POST" action="{{ route('admin.settings.payment.update') }}" class="max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    @csrf
    @method('PUT')

    <div class="space-y-6 p-6">
        <div>
            <label for="instapay_address" class="mb-2 block text-sm font-semibold text-slate-700">{{ __("custom.InstaPay number or address") }}</label>
            <input type="text" id="instapay_address" name="instapay_address" dir="ltr" maxlength="100"
                   value="{{ old('instapay_address', $instapay['address']) }}" placeholder="01012345678 / name@instapay" class="{{ $input }}">
            @error('instapay_address')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="instapay_account_name" class="mb-2 block text-sm font-semibold text-slate-700">{{ __("custom.Account holder name") }}</label>
            <input type="text" id="instapay_account_name" name="instapay_account_name" maxlength="100"
                   value="{{ old('instapay_account_name', $instapay['account_name']) }}" class="{{ $input }}">
            @error('instapay_account_name')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <p class="text-xs text-slate-500">{{ __("custom.Leave the number empty to hide the payment instructions and show a message to contact support instead.") }}</p>
    </div>

    <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-4">
        <button type="submit" class="rounded-lg bg-[#146356] px-6 py-2.5 text-sm font-semibold text-white hover:brightness-110">{{ __("custom.Save Changes") }}</button>
    </div>
</form>
@endsection
