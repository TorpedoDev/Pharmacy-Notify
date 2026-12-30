@extends("user.layout.user")
@section("title" , __("custom.Subscription"))
@section("content")

@php
    $input = "w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100";
    $statusStyle = [
        'trial'   => 'border-amber-200 bg-amber-50 text-amber-900',
        'active'  => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'expired' => 'border-red-200 bg-red-50 text-red-900',
        'none'    => 'border-red-200 bg-red-50 text-red-900',
    ][$state];
    $instapay = \App\Support\PaymentSettings::instapay();
@endphp

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Subscription") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Subscription") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Your plan, your free trial and how to pay.") }}</p>
</div>

{{-- Where the pharmacy stands --}}
<div class="mb-6 rounded-2xl border p-6 {{ $statusStyle }}">
    @if ($state === 'trial')
        <p class="text-lg font-bold">{{ __("custom.Free trial") }}</p>
        <p class="mt-1 text-sm">
            {{ __("custom.:days days left in your free trial", ['days' => $current->daysLeft()]) }}
            · {{ __("custom.Plan") }}: <strong>{{ $current->plan->name }}</strong>
            · {{ __("custom.Ends on") }} {{ $current->endDate()->format('Y-m-d') }}
        </p>
    @elseif ($state === 'active')
        <p class="text-lg font-bold">{{ __("custom.Active subscription") }}</p>
        <p class="mt-1 text-sm">
            {{ __("custom.Plan") }}: <strong>{{ $current->plan->name }}</strong>
            · {{ __("custom.:days days left in your subscription", ['days' => $current->daysLeft()]) }}
            · {{ __("custom.Ends on") }} {{ $current->endDate()->format('Y-m-d') }}
        </p>
    @else
        <p class="text-lg font-bold">{{ __("custom.Your subscription has ended") }}</p>
        <p class="mt-1 text-sm">
            @if ($latest)
                {{ __("custom.It ended on") }} {{ $latest->endDate()->format('Y-m-d') }}.
            @endif
            {{ __("custom.Choose a plan below and send the transfer receipt to continue.") }}
        </p>
    @endif

    @if ($upcoming)
        <p class="mt-3 text-sm">
            {{ __("custom.Paid plan") }} <strong>{{ $upcoming->plan->name }}</strong>
            {{ __("custom.starts on") }} {{ $upcoming->startDate()->format('Y-m-d') }}
            ({{ __("custom.right after the current period") }}).
        </p>
    @endif
</div>

@if ($pendingPayment)
    <div class="mb-6 rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-semibold text-slate-900">{{ __("custom.Your payment is waiting for review") }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $pendingPayment->plan?->name ?? $pendingPayment->pack?->name }} · {{ number_format($pendingPayment->amount, 2) }} {{ __("custom.currency") }}
                    · {{ __("custom.Reference") }}: <span dir="ltr">{{ $pendingPayment->reference }}</span>
                </p>
            </div>
            <x-order-status-badge status="pending" />
        </div>
    </div>
@else
    {{-- Choose a plan and pay --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ route('billing.payments.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="space-y-6 p-6">
                <h2 class="text-lg font-bold text-slate-900">{{ __("custom.Subscribe or renew") }}</h2>

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <ul class="list-disc pl-5 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Plans --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    @forelse ($plans as $plan)
                        <label class="relative cursor-pointer">
                            <input type="radio" name="plan_id" value="{{ $plan->id }}"
                                   data-price="{{ $plan->price }}"
                                   class="peer sr-only"
                                   @checked(old('plan_id', $current?->plan_id ?? $latest?->plan_id) == $plan->id)>
                            <div class="rounded-xl border border-slate-200 p-4 transition peer-checked:border-[#146356] peer-checked:bg-emerald-50 peer-checked:ring-2 peer-checked:ring-[#146356]/30">
                                <p class="font-bold text-slate-900">{{ $plan->name }}</p>
                                <p class="mt-1 text-2xl font-black text-[#146356]">
                                    {{ number_format($plan->price, 2) }}
                                    <span class="text-sm font-semibold">{{ __("custom.currency") }}</span>
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ rtrim(rtrim(number_format($plan->period_value, 2), '0'), '.') }} {{ __('custom.' . $plan->period_type->name) }}
                                </p>
                                <p class="mt-2 text-xs text-slate-500">
                                    {{ $plan->allowed_users }} {{ __("custom.User") }} ·
                                    {{ __("custom.Serve") }} {{ $plan->allowed_customers }} {{ __("custom.Patient") }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $plan->monthly_messages === null ? __('custom.Unlimited') : number_format($plan->monthly_messages) }} {{ __('custom.WhatsApp messages / month') }}
                                </p>
                            </div>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500 md:col-span-3">{{ __("custom.No plans are available right now.") }}</p>
                    @endforelse
                </div>

                {{-- InstaPay instructions --}}
                <div class="rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                    <p class="font-semibold text-slate-900">{{ __("custom.How to pay with InstaPay") }}</p>

                    @if ($instapay['address'])
                        <ol class="mt-2 list-decimal space-y-1 ps-5">
                            <li>
                                {{ __("custom.Transfer") }}
                                <strong id="amount" class="text-[#146356]">—</strong>
                                {{ __("custom.currency") }}
                                {{ __("custom.to this InstaPay address") }}:
                                <strong dir="ltr" class="select-all">{{ $instapay['address'] }}</strong>
                                @if ($instapay['account_name'])
                                    ({{ $instapay['account_name'] }})
                                @endif
                            </li>
                            <li>{{ __("custom.Write the transfer reference number below and upload a screenshot of the receipt.") }}</li>
                            <li>{{ __("custom.We review it and activate your subscription, usually within a few hours.") }}</li>
                        </ol>
                    @else
                        <p class="mt-2">{{ __("custom.Payment details will be shared by our support team.") }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label for="reference" class="mb-2 block text-sm font-semibold text-slate-700">
                            {{ __("custom.Transfer reference") }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}" maxlength="100"
                               placeholder="{{ __("custom.InstaPay reference number") }}" class="{{ $input }}">
                    </div>

                    <div>
                        <label for="receipt" class="mb-2 block text-sm font-semibold text-slate-700">
                            {{ __("custom.Receipt screenshot") }} <span class="text-red-500">*</span>
                        </label>
                        <input type="file" id="receipt" name="receipt" accept="image/png,image/jpeg,image/webp"
                               class="{{ $input }} file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="submit"
                        class="submitbtn inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-4 focus:ring-indigo-200 active:scale-[0.98]">
                    {{ __("custom.Send payment") }}
                </button>
            </div>
        </form>
    </div>
@endif

{{-- Message balance and extra packs --}}
<div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="space-y-5 p-6">
        <h2 class="text-lg font-bold text-slate-900">{{ __("custom.WhatsApp messages") }}</h2>

        <x-message-balance :messages="$messages" />

        @if ($credits->isNotEmpty())
            <div class="text-sm text-slate-600">
                <p class="mb-1 font-semibold text-slate-800">{{ __("custom.Extra credit") }}</p>
                <ul class="space-y-1">
                    @foreach ($credits as $credit)
                        <li>{{ $credit->remaining }} / {{ $credit->total }}
                            · {{ $credit->expires_at ? __('custom.Expires').' '.$credit->expires_at->format('Y-m-d') : __('custom.Never expires') }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($packs->isNotEmpty())
            @if ($pendingPayment)
                <p class="text-sm text-slate-500">{{ __("custom.Finish your pending payment review before buying a message pack.") }}</p>
            @else
                <form method="POST" action="{{ route('billing.payments.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <p class="font-semibold text-slate-800">{{ __("custom.Need more messages? Buy a message pack") }}</p>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        @foreach ($packs as $pack)
                            <label class="relative cursor-pointer">
                                <input type="radio" name="message_pack_id" value="{{ $pack->id }}" class="peer sr-only" @checked(old('message_pack_id') == $pack->id)>
                                <div class="rounded-xl border border-slate-200 p-4 transition peer-checked:border-[#146356] peer-checked:bg-emerald-50 peer-checked:ring-2 peer-checked:ring-[#146356]/30">
                                    <p class="font-bold text-slate-900">{{ $pack->name }}</p>
                                    <p class="mt-1 text-2xl font-black text-[#146356]">{{ number_format($pack->price, 2) }} <span class="text-sm font-semibold">{{ __("custom.currency") }}</span></p>
                                    <p class="text-xs text-slate-500">{{ number_format($pack->messages) }} {{ __("custom.messages") }}
                                        · {{ $pack->validity_months ? __('custom.Valid for').' '.$pack->validity_months.' '.__('custom.months') : __('custom.Never expires') }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <input type="text" name="reference" maxlength="100" placeholder="{{ __("custom.InstaPay reference number") }}" class="{{ $input }}">
                        <input type="file" name="receipt" accept="image/png,image/jpeg,image/webp"
                               class="{{ $input }} file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                    </div>
                    @if ($instapay['address'])
                        <p class="text-xs text-slate-500">{{ __("custom.to this InstaPay address") }}: <strong dir="ltr" class="select-all">{{ $instapay['address'] }}</strong></p>
                    @endif
                    <div class="flex justify-end">
                        <button type="submit" class="submitbtn inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition">{{ __("custom.Send payment") }}</button>
                    </div>
                </form>
            @endif
        @endif
    </div>
</div>

{{-- Payment history --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-4">
        <h2 class="text-lg font-bold text-slate-900">{{ __("custom.Payment history") }}</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4 font-semibold">{{ __("custom.Date") }}</th>
                    <th class="px-6 py-4 font-semibold">{{ __("custom.Plan") }}</th>
                    <th class="px-6 py-4 font-semibold">{{ __("custom.Amount") }}</th>
                    <th class="px-6 py-4 font-semibold">{{ __("custom.Reference") }}</th>
                    <th class="px-6 py-4 font-semibold">{{ __("custom.Status") }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="whitespace-nowrap px-6 py-4">{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                        <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-900">{{ $payment->plan?->name ?? $payment->pack?->name }}</td>
                        <td class="whitespace-nowrap px-6 py-4">{{ number_format($payment->amount, 2) }} {{ __("custom.currency") }}</td>
                        <td class="whitespace-nowrap px-6 py-4" dir="ltr">{{ $payment->reference }}</td>
                        <td class="px-6 py-4">
                            <x-order-status-badge :status="$payment->status" />
                            @if ($payment->status === 'rejected' && $payment->admin_note)
                                <p class="mt-1 text-xs text-red-600">{{ $payment->admin_note }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-slate-500">{{ __("custom.No payments yet") }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push("scripts")

@if(session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: '{{ __("custom.Success!") }}',
            text: @json(session('success')),
            timer: 2500,
            showConfirmButton: false,
            timerProgressBar: true,
            customClass: { popup: 'rounded-2xl shadow-2xl' }
        });
    </script>
@endif

<script>
    // Show the amount of the chosen plan inside the InstaPay instructions
    function showAmount() {
        const checked = document.querySelector('input[name="plan_id"]:checked');
        const amount = document.getElementById('amount');
        if (amount) amount.textContent = checked ? parseFloat(checked.dataset.price).toFixed(2) : '—';
    }
    document.querySelectorAll('input[name="plan_id"]').forEach(r => r.addEventListener('change', showAmount));
    showAmount();
</script>
@endpush
