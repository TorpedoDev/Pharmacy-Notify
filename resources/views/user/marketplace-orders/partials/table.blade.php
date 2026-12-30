<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-6 py-4 font-semibold">#</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Medication") }}</th>
                <th class="px-6 py-4 font-semibold">{{ $type === 'incoming' ? __("custom.Buyer Pharmacy") : __("custom.Seller Pharmacy") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Quantity") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Unit Price") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Total") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Status") }}</th>
                <th class="px-6 py-4 text-right font-semibold">{{ __("custom.Actions") }}</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-500">#{{ $order->id }}</td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <p class="font-semibold text-slate-900">{{ $order->medication_name }}</p>
                        <p class="text-xs text-slate-400">{{ __("custom.Expiry Date") }}: {{ $order->expiry_date->format('Y-m-d') }}</p>
                        @if($order->note)
                            <p class="mt-1 max-w-xs truncate text-xs text-slate-500" title="{{ $order->note }}">{{ $order->note }}</p>
                        @endif
                    </td>

                    <td class="px-6 py-4">
                        <x-tenant-contact :tenant="$type === 'incoming' ? $order->buyer : $order->seller" />
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">{{ $order->quantity }}</td>
                    <td class="whitespace-nowrap px-6 py-4">{{ number_format($order->unit_price, 2) }}</td>
                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#146356]">{{ number_format($order->total_price, 2) }}</td>
                    <td class="whitespace-nowrap px-6 py-4"><x-order-status-badge :status="$order->status" /></td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="flex justify-end gap-2">
                            @php
                                $actions = $type === 'incoming'
                                    ? array_values(array_intersect(\App\Models\MarketplaceOrder::TRANSITIONS[$order->status], ['confirmed', 'rejected', 'delivered']))
                                    : array_values(array_intersect(\App\Models\MarketplaceOrder::TRANSITIONS[$order->status], ['cancelled']));
                                $btn = [
                                    'confirmed' => 'bg-[#146356] text-white hover:bg-[#1C8272]',
                                    'delivered' => 'bg-emerald-600 text-white hover:bg-emerald-700',
                                    'rejected'  => 'border border-red-200 bg-white text-red-600 hover:bg-red-50',
                                    'cancelled' => 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50',
                                ];
                            @endphp

                            @foreach ($actions as $action)
                                <form method="POST" action="{{ route('marketplace-orders.status', $order) }}" class="status-form" data-action="{{ $action }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $action }}">
                                    <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold transition {{ $btn[$action] }}">
                                        {{ __('custom.action_' . $action) }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-6 py-16 text-center">
                        <h3 class="text-base font-semibold text-slate-900">{{ __("custom.No orders found") }}</h3>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($orders->hasPages())
    <div class="border-t border-slate-200 px-6 py-4">
        {{ $orders->links() }}
    </div>
@endif
