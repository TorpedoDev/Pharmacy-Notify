@extends("user.layout.user")
@section("title" , __("custom.Order Medication"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('marketplace.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Marketplace") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Order Medication") }}</li>
    </ol>
</nav>

@php $input = "w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"; @endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

    {{-- Listing details --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-bold text-slate-900">{{ $listing->medication_name }}</h1>

        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __("custom.Offered by") }}</p>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $listing->tenant->name }}</p>
            @if ($listing->tenant->purchasing_manager_name)
                <p class="mt-0.5 text-slate-600">{{ __("custom.Purchasing manager") }}: {{ $listing->tenant->purchasing_manager_name }}</p>
            @endif
            @if ($listing->tenant->addressLabel())
                <p class="mt-0.5 text-slate-600">{{ $listing->tenant->addressLabel() }}</p>
            @endif
            @php
                $waLink = $listing->tenant->whatsappLink(__("custom.Hello, I am interested in your offer of :medication on Kabsula.", ['medication' => $listing->medication_name]));
            @endphp
            @if ($waLink)
                <a href="{{ $waLink }}" target="_blank" rel="noopener"
                   class="mt-3 inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                    {{ __("custom.Contact on WhatsApp") }}
                    <span dir="ltr">{{ $listing->tenant->phone }}</span>
                </a>
            @endif
        </div>

        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-slate-500">{{ __("custom.Sale Price") }}</dt>
                <dd class="font-semibold text-[#146356]">{{ number_format($listing->sale_price, 2) }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ __("custom.Available Quantity") }}</dt>
                <dd class="font-semibold text-slate-900">{{ $listing->quantity }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ __("custom.Expiry Date") }}</dt>
                <dd class="font-semibold text-slate-900">{{ $listing->expiry_date->format('Y-m-d') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Order form --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ route('marketplace.order', $listing) }}">
            @csrf

            <div class="space-y-5 p-6">
                <h2 class="text-lg font-bold text-slate-900">{{ __("custom.Order Details") }}</h2>

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <ul class="list-disc pl-5 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="quantity" class="mb-2 block text-sm font-semibold text-slate-700">
                        {{ __("custom.Quantity") }} <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="quantity" name="quantity" min="1" max="{{ $listing->quantity }}"
                           value="{{ old('quantity', 1) }}" class="{{ $input }}"
                           data-price="{{ $listing->sale_price }}">
                </div>

                <div>
                    <label for="note" class="mb-2 block text-sm font-semibold text-slate-700">{{ __("custom.Note") }}</label>
                    <textarea id="note" name="note" rows="3" class="{{ $input }}">{{ old('note') }}</textarea>
                </div>

                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm">
                    <span class="text-slate-500">{{ __("custom.Total") }}</span>
                    <span id="total" class="text-lg font-bold text-[#146356]">{{ number_format($listing->sale_price, 2) }}</span>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('marketplace.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
                    {{ __("custom.Cancel") }}
                </a>
                <button type="submit"
                        class="submitbtn inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-4 focus:ring-indigo-200 active:scale-[0.98]">
                    {{ __("custom.Place Order") }}
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push("scripts")
<script>
    $('#quantity').on('input', function () {
        const qty = parseInt($(this).val()) || 0;
        const price = parseFloat($(this).data('price'));
        $('#total').text((qty * price).toFixed(2));
    });
</script>
@endpush
