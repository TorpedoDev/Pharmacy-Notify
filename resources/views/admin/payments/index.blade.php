@extends("admin.layout.admin")
@section("title" , __("custom.Subscription Payments"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Subscription Payments") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Subscription Payments") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.InstaPay transfers sent by pharmacies. Approving one activates the subscription.") }}</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <input id="search" name="search" type="text"
                   placeholder="{{ __("custom.Search by pharmacy, phone or reference...") }}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#146356] focus:ring-4 focus:ring-indigo-100 md:max-w-sm">

            <select id="status" name="status"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition">
                <option value="">{{ __("custom.All Types") }}</option>
                @foreach (\App\Models\SubscriptionPayment::STATUSES as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ __('custom.status_' . $s) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="loading" class="hidden px-6 py-3 text-sm text-indigo-600">{{ __("custom.Loading...") }}</div>

    <div id="payments-table">
        @include('admin.payments.partials.table')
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

    function loadPayments(url = "{{ route('admin.payments.index') }}") {
        $('#loading').removeClass('hidden');
        $.ajax({
            url: url,
            type: 'GET',
            data: { search: $('#search').val(), status: $('#status').val() },
            success: function (response) { $('#payments-table').html(response); },
            error: function () { alert('{{ __("custom.Something went wrong.") }}'); },
            complete: function () { $('#loading').addClass('hidden'); }
        });
    }

    $('#search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadPayments, 400);
    });

    $('#status').on('change', function () { loadPayments(); });

    $(document).on('click', '#payments-table .pagination a', function (e) {
        e.preventDefault();
        loadPayments($(this).attr('href'));
    });
});

// Confirm before approving
$(document).on('submit', '.approve-form', function (e) {
    e.preventDefault();
    const form = this;

    Swal.fire({
        title: '{{ __("custom.Approve this payment?") }}',
        text: '{{ __("custom.The pharmacy subscription will be activated.") }}',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '{{ __("custom.Approve") }}',
        cancelButtonText: '{{ __("custom.Cancel") }}',
        confirmButtonColor: '#146356',
        cancelButtonColor: '#64748b',
        reverseButtons: true
    }).then((result) => { if (result.isConfirmed) form.submit(); });
});

// Ask for an optional reason before rejecting
$(document).on('submit', '.reject-form', function (e) {
    e.preventDefault();
    const form = this;

    Swal.fire({
        title: '{{ __("custom.Reject this payment?") }}',
        input: 'text',
        inputPlaceholder: '{{ __("custom.Reason (the pharmacy will see it)") }}',
        showCancelButton: true,
        confirmButtonText: '{{ __("custom.Reject") }}',
        cancelButtonText: '{{ __("custom.Cancel") }}',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        reverseButtons: true
    }).then((result) => {
        if (!result.isConfirmed) return;
        form.querySelector('input[name="admin_note"]').value = result.value || '';
        form.submit();
    });
});
</script>
@endpush
