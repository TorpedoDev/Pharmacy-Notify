@extends("user.layout.user")
@section("title" , __("custom.My Listings"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.My Listings") }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.My Listings") }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __("custom.Near-expiry medications you offer to other pharmacies.") }}</p>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
    <a href="{{ route('listings.import') }}"
       class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#146356] bg-white px-5 py-2.5 text-sm font-semibold text-[#146356] shadow-sm transition hover:bg-emerald-50">
        {{ __("custom.Import from Excel") }}
    </a>
    <a href="{{ route('listings.create') }}"
       class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#146356] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1C8272] focus:outline-none focus:ring-4 focus:ring-indigo-200 active:scale-[0.98]">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        {{ __("custom.Add New Listing") }}
    </a>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <input id="search" name="search" type="text"
                   placeholder="{{ __("custom.Search listings...") }}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#146356] focus:ring-4 focus:ring-indigo-100 md:max-w-sm">

            <select id="status" name="status"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition">
                <option value="">{{ __("custom.All Types") }}</option>
                <option value="active">{{ __("custom.status_active") }}</option>
                <option value="sold_out">{{ __("custom.status_sold_out") }}</option>
                <option value="cancelled">{{ __("custom.status_cancelled") }}</option>
            </select>
        </div>
    </div>

    <div id="loading" class="hidden px-6 py-3 text-sm text-indigo-600">{{ __("custom.Loading...") }}</div>

    <div id="listings-table">
        @include('user.listings.partials.table')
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

@if(session('error'))
    <script>
        Swal.fire({ icon: 'error', title: '{{ __("custom.Error!") }}', text: @json(session('error')), confirmButtonColor: '#146356' });
    </script>
@endif

<script>
$(document).ready(function () {
    let searchTimeout;

    function loadListings(url = "{{ route('listings.index') }}") {
        $('#loading').removeClass('hidden');
        $.ajax({
            url: url,
            type: 'GET',
            data: { search: $('#search').val(), status: $('#status').val() },
            success: function (response) { $('#listings-table').html(response); },
            error: function () { alert('{{ __("custom.Something went wrong.") }}'); },
            complete: function () { $('#loading').addClass('hidden'); }
        });
    }

    $('#search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadListings, 400);
    });

    $('#status').on('change', function () { loadListings(); });

    $(document).on('click', '#listings-table .pagination a', function (e) {
        e.preventDefault();
        loadListings($(this).attr('href'));
    });
});

$(document).on('click', '.delete-btn', function () {
    let url = $(this).data('url');
    let name = $(this).data('name');

    Swal.fire({
        title: '{{ __("custom.Delete Listing?") }}',
        html: `{{ __("custom.Are you sure you want to delete") }} <strong>${name}</strong> {{ __("custom.?") }}
               <br><span style="color:#ef4444">{{ __("custom.This action cannot be undone.") }}</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '{{ __("custom.Yes, Delete") }}',
        cancelButtonText: '{{ __("custom.Cancel") }}',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        reverseButtons: true
    }).then((result) => {
        if (!result.isConfirmed) return;

        $.ajax({
            url: url,
            type: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function () { window.location.reload(); },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __("custom.Error!") }}',
                    text: xhr.responseJSON?.message ?? '{{ __("custom.Something went wrong.") }}',
                    confirmButtonColor: '#146356'
                });
            }
        });
    });
});
</script>
@endpush
