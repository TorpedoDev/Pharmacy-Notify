<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-6 py-4 font-semibold">#</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Medication") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Sale Price") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Quantity") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Expiry Date") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Status") }}</th>
                <th class="w-32 px-6 py-4 text-right font-semibold">{{ __("custom.Actions") }}</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse ($listings as $listing)
                @php $expired = $listing->expiry_date->lt(now()->startOfDay()); @endphp
                <tr class="group transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-500">{{ $loop->iteration }}</td>

                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-900">{{ $listing->medication_name }}</td>

                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#146356]">{{ number_format($listing->sale_price, 2) }}</td>

                    <td class="whitespace-nowrap px-6 py-4">{{ $listing->quantity }}</td>

                    <td class="whitespace-nowrap px-6 py-4 {{ $expired ? 'text-red-600 font-semibold' : '' }}">
                        {{ $listing->expiry_date->format('Y-m-d') }}
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        @if ($expired && $listing->status === 'active')
                            <x-order-status-badge status="cancelled" />
                        @else
                            <x-order-status-badge :status="$listing->status" />
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('listings.edit', $listing) }}" title="Edit"
                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </a>

                            <button type="button"
                                    data-url="{{ route('listings.destroy', $listing->id) }}"
                                    data-name="{{ $listing->medication_name }}"
                                    title="Delete"
                                    class="delete-btn inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <h3 class="text-base font-semibold text-slate-900">{{ __("custom.No listings found") }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ __("custom.Add your first near-expiry medication for sale.") }}</p>
                        <a href="{{ route('listings.create') }}"
                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#146356] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1C8272]">
                            <span>+</span> {{ __("custom.Add New Listing") }}
                        </a>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($listings->hasPages())
    <div class="border-t border-slate-200 px-6 py-4">
        {{ $listings->links() }}
    </div>
@endif
