@extends("admin.layout.admin")
@section("title" , __("custom.Marketplace Orders"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Marketplace Orders") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Marketplace Orders") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.All orders placed between pharmacies for near-expiry medications.") }}</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <input id="search" name="search" type="text"
                   placeholder="{{ __("custom.Search by pharmacy or medication...") }}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#146356] focus:ring-4 focus:ring-indigo-100 md:max-w-sm">

            <select id="status" name="status"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition">
                <option value="">{{ __("custom.All Types") }}</option>
                @foreach (\App\Models\MarketplaceOrder::STATUSES as $s)
                    <option value="{{ $s }}">{{ __('custom.status_' . $s) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="loading" class="hidden px-6 py-3 text-sm text-indigo-600">{{ __("custom.Loading...") }}</div>

    <div id="orders-table">
        @include('admin.marketplace-orders.partials.table')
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

@if($errors->any())
    <script>
        Swal.fire({ icon: 'error', title: '{{ __("custom.Error!") }}', text: @json($errors->first()), confirmButtonColor: '#146356' });
    </script>
@endif

<script>
$(document).ready(function () {
    let searchTimeout;

    function loadOrders(url = "{{ route('admin.marketplace-orders.index') }}") {
        $('#loading').removeClass('hidden');
        $.ajax({
            url: url,
            type: 'GET',
            data: { search: $('#search').val(), status: $('#status').val() },
            success: function (response) { $('#orders-table').html(response); },
            error: function () { alert('{{ __("custom.Something went wrong.") }}'); },
            complete: function () { $('#loading').addClass('hidden'); }
        });
    }

    $('#search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadOrders, 400);
    });

    $('#status').on('change', function () { loadOrders(); });

    $(document).on('click', '#orders-table .pagination a', function (e) {
        e.preventDefault();
        loadOrders($(this).attr('href'));
    });
});
</script>
@endpush
