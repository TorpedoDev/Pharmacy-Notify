<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-6 py-4 font-semibold">#</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Pharmacy") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Plan") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Amount") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Reference") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Receipt") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Date") }}</th>
                <th class="px-6 py-4 font-semibold">{{ __("custom.Status") }}</th>
                <th class="px-6 py-4 text-right font-semibold">{{ __("custom.Actions") }}</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse ($payments as $payment)
                <tr class="transition hover:bg-slate-50">
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-500">#{{ $payment->id }}</td>

                    <td class="px-6 py-4">
                        <p class="font-semibold text-slate-900">{{ $payment->tenant->name }}</p>
                        <p class="text-xs text-slate-500" dir="ltr">{{ $payment->tenant->phone }}</p>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">@if($payment->pack)
                        {{ $payment->pack->name }} <span class="text-xs text-slate-500">({{ __('custom.Message pack') }})</span>
                    @else
                        {{ $payment->plan?->name }}
                    @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#146356]">
                        {{ number_format($payment->amount, 2) }} {{ __("custom.currency") }}
                    </td>

                    <td class="whitespace-nowrap px-6 py-4" dir="ltr">{{ $payment->reference }}</td>

                    <td class="whitespace-nowrap px-6 py-4">
                        <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank"
                           class="font-semibold text-indigo-600 hover:underline">{{ __("custom.View receipt") }}</a>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-500">{{ $payment->created_at->format('Y-m-d H:i') }}</td>

                    <td class="px-6 py-4">
                        <x-order-status-badge :status="$payment->status" />
                        @if ($payment->admin_note)
                            <p class="mt-1 max-w-[180px] text-xs text-slate-500">{{ $payment->admin_note }}</p>
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        @if ($payment->isPending())
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="approve-form">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg bg-[#146356] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#1C8272]">
                                        {{ __("custom.Approve") }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="reject-form">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="admin_note" value="">
                                    <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                        {{ __("custom.Reject") }}
                                    </button>
                                </form>
                            </div>
                        @else
                            <span class="block text-right text-xs text-slate-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-6 py-16 text-center">
                        <h3 class="text-base font-semibold text-slate-900">{{ __("custom.No payments found") }}</h3>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($payments->hasPages())
    <div class="border-t border-slate-200 px-6 py-4">
        {{ $payments->links() }}
    </div>
@endif
