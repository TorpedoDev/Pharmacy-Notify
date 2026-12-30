@extends("user.layout.user")
@section("title" , __("custom.Marketplace Orders"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Marketplace Orders") }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Marketplace Orders") }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __("custom.Orders you received and orders you sent to other pharmacies.") }}</p>
    </div>

    <a href="{{ route('marketplace.index') }}"
       class="inline-flex items-center justify-center rounded-lg bg-[#146356] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1C8272]">
        {{ __("custom.Browse Marketplace") }}
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    {{-- Tabs + filter --}}
    <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
        <div class="flex gap-2">
            <a href="{{ route('marketplace-orders.index', ['type' => 'incoming']) }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $type === 'incoming' ? 'bg-[#146356] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ __("custom.Incoming Orders") }}
                @if($pendingIncoming > 0)
                    <span class="ml-1 rounded-full bg-amber-400 px-2 py-0.5 text-[11px] text-white">{{ $pendingIncoming }}</span>
                @endif
            </a>
            <a href="{{ route('marketplace-orders.index', ['type' => 'outgoing']) }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $type === 'outgoing' ? 'bg-[#146356] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ __("custom.My Orders") }}
            </a>
        </div>

        <select id="status" name="status"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition">
            <option value="">{{ __("custom.All Types") }}</option>
            @foreach (\App\Models\MarketplaceOrder::STATUSES as $s)
                <option value="{{ $s }}">{{ __('custom.status_' . $s) }}</option>
            @endforeach
        </select>
    </div>

    <div id="loading" class="hidden px-6 py-3 text-sm text-indigo-600">{{ __("custom.Loading...") }}</div>

    <div id="orders-table">
        @include('user.marketplace-orders.partials.table')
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
            timer: 2000,
            showConfirmButton: false,
            timerProgressBar: true,
            customClass: { popup: 'rounded-2xl shadow-2xl' }
        });
    </script>
@endif

@if(session('error') || $errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: '{{ __("custom.Error!") }}',
            text: @json(session('error') ?? $errors->first()),
            confirmButtonColor: '#146356'
        });
    </script>
@endif

<script>
$(document).ready(function () {
    function loadOrders(url = "{{ route('marketplace-orders.index') }}") {
        $('#loading').removeClass('hidden');
        $.ajax({
            url: url,
            type: 'GET',
            data: { type: '{{ $type }}', status: $('#status').val() },
            success: function (response) { $('#orders-table').html(response); },
            error: function () { alert('{{ __("custom.Something went wrong.") }}'); },
            complete: function () { $('#loading').addClass('hidden'); }
        });
    }

    $('#status').on('change', function () { loadOrders(); });

    $(document).on('click', '#orders-table .pagination a', function (e) {
        e.preventDefault();
        loadOrders($(this).attr('href'));
    });
});

// Ask before changing an order status
$(document).on('submit', '.status-form', function (e) {
    e.preventDefault();
    const form = this;
    const action = $(form).data('action');

    Swal.fire({
        title: '{{ __("custom.Are you sure?") }}',
        text: $(form).find('button').text().trim(),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '{{ __("custom.Yes") }}',
        cancelButtonText: '{{ __("custom.Cancel") }}',
        confirmButtonColor: action === 'rejected' || action === 'cancelled' ? '#dc2626' : '#146356',
        cancelButtonColor: '#64748b',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });
});
</script>
@endpush
