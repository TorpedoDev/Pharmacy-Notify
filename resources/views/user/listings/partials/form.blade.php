@php
    $input = "w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100";
    $listing = $listing ?? null;
@endphp

<div class="space-y-6 p-6">

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="font-semibold text-red-800">{{ __("custom.Please fix the following errors:") }}</p>
            <ul class="mt-1 list-disc pl-5 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

        {{-- Medication --}}
        <div class="md:col-span-2">
            <label for="medication_name" class="mb-2 block text-sm font-semibold text-slate-700">
                {{ __("custom.Medication") }} <span class="text-red-500">*</span>
            </label>
            <input type="text" id="medication_name" name="medication_name" list="medication-names"
                   value="{{ old('medication_name', $listing?->medication_name) }}"
                   placeholder="{{ __("custom.Enter name") }}"
                   class="{{ $input }} @error('medication_name') border-red-400 @enderror">
            <datalist id="medication-names">
                @foreach ($medicationNames as $name)
                    <option value="{{ $name }}"></option>
                @endforeach
            </datalist>
            @error('medication_name')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Sale price --}}
        <div>
            <label for="sale_price" class="mb-2 block text-sm font-semibold text-slate-700">
                {{ __("custom.Sale Price") }} <span class="text-red-500">*</span>
            </label>
            <input type="number" step="0.01" min="0.01" id="sale_price" name="sale_price"
                   value="{{ old('sale_price', $listing?->sale_price) }}"
                   class="{{ $input }} @error('sale_price') border-red-400 @enderror">
            @error('sale_price')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Quantity --}}
        <div>
            <label for="quantity" class="mb-2 block text-sm font-semibold text-slate-700">
                {{ __("custom.Quantity For Sale") }} <span class="text-red-500">*</span>
            </label>
            <input type="number" min="1" step="1" id="quantity" name="quantity"
                   value="{{ old('quantity', $listing?->quantity) }}"
                   class="{{ $input }} @error('quantity') border-red-400 @enderror">
            @error('quantity')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Expiry date --}}
        <div>
            <label for="expiry_date" class="mb-2 block text-sm font-semibold text-slate-700">
                {{ __("custom.Expiry Date") }} <span class="text-red-500">*</span>
            </label>
            <input type="date" id="expiry_date" name="expiry_date" min="{{ now()->toDateString() }}"
                   value="{{ old('expiry_date', $listing?->expiry_date?->toDateString()) }}"
                   class="{{ $input }} @error('expiry_date') border-red-400 @enderror">
            @error('expiry_date')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Status (edit only) --}}
        @if ($listing)
            <div>
                <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">
                    {{ __("custom.Status") }}
                </label>
                <select id="status" name="status" class="{{ $input }}">
                    <option value="active" @selected(old('status', $listing->status) !== 'cancelled')>{{ __("custom.status_active") }}</option>
                    <option value="cancelled" @selected(old('status', $listing->status) === 'cancelled')>{{ __("custom.status_cancelled") }}</option>
                </select>
            </div>
        @endif

    </div>
</div>

<div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
    <a href="{{ route('listings.index') }}"
       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
        {{ __("custom.Cancel") }}
    </a>
    <button type="submit"
            class="submitbtn inline-flex items-center justify-center gap-2 rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-4 focus:ring-indigo-200 active:scale-[0.98]">
        {{ $listing ? __("custom.Save Changes") : __("custom.Add Listing") }}
    </button>
</div>
