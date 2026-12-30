<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-6 py-4 font-semibold">#</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Order") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Quantity") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Total") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Date") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Status") }}</th>
                <th class="px-6 py-4 text-right font-semibold">{{ __("custom.Actions") }}</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-500">#{{ $order->id }}</td>

                    <td class="px-6 py-4">
                        <p class="font-semibold text-slate-900">
                            {{ __("custom.pharmacy_ordered_from", ['buyer' => $order->buyer->name, 'seller' => $order->seller->name]) }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ $order->medication_name }}
                            · {{ __("custom.Expiry Date") }}: {{ $order->expiry_date->format('Y-m-d') }}
                        </p>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">{{ $order->quantity }}</td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <span class="font-semibold text-[#146356]">{{ number_format($order->total_price, 2) }}</span>
                        <span class="block text-xs text-slate-400">{{ number_format($order->unit_price, 2) }} × {{ $order->quantity }}</span>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-500">{{ $order->created_at->format('Y-m-d H:i') }}</td>

                    <td class="whitespace-nowrap px-6 py-4"><x-order-status-badge :status="$order->status" /></td>

                    <td class="whitespace-nowrap px-6 py-4 text-right">
                        <a href="{{ route('admin.marketplace-orders.show', $order) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#146356] hover:text-[#146356]">
                            {{ __("custom.View") }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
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
