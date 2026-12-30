<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Medication") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Pharmacy") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Sale Price") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Available Quantity") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Expiry Date") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.WhatsApp") }}</th>
                <th class="w-32 px-6 py-4 text-right font-semibold">{{ __("custom.Actions") }}</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse ($listings as $listing)
                @php $daysLeft = (int) now()->startOfDay()->diffInDays($listing->expiry_date, false); @endphp
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-900">{{ $listing->medication_name }}</td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <span class="block font-semibold text-slate-900">{{ $listing->tenant->name }}</span>
                        @if ($listing->tenant->addressLabel())
                            <span class="mt-0.5 block text-xs text-slate-500">{{ $listing->tenant->addressLabel() }}</span>
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#146356]">{{ number_format($listing->sale_price, 2) }}</td>

                    <td class="whitespace-nowrap px-6 py-4">{{ $listing->quantity }}</td>

                    <td class="whitespace-nowrap px-6 py-4">
                        {{ $listing->expiry_date->format('Y-m-d') }}
                        <span class="block text-xs {{ $daysLeft <= 30 ? 'text-red-500' : 'text-slate-400' }}">
                            {{ __("custom.:days days left", ['days' => $daysLeft]) }}
                        </span>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        @php
                            $waLink = $listing->tenant->whatsappLink(__("custom.Hello, I am interested in your offer of :medication on Kabsula.", ['medication' => $listing->medication_name]));
                        @endphp
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                               title="{{ __("custom.Contact on WhatsApp") }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.1c-.2.6-1.2 1.2-1.7 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8 0-1.3.7-2 1-2.3.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2Z"/></svg>
                                <span dir="ltr">{{ $listing->tenant->phone }}</span>
                            </a>
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="flex justify-end">
                            <a href="{{ route('marketplace.show', $listing) }}"
                               class="inline-flex items-center rounded-lg bg-[#146356] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#1C8272]">
                                {{ __("custom.Order") }}
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <h3 class="text-base font-semibold text-slate-900">{{ __("custom.No listings found") }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ __("custom.No pharmacy is offering medications right now.") }}</p>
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
