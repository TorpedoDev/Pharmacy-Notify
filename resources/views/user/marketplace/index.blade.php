@extends("user.layout.user")
@section("title" , __("custom.Marketplace"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Marketplace") }}</li>
    </ol>
</nav>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Marketplace") }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __("custom.Near-expiry medications offered by other pharmacies.") }}</p>
    </div>

    <a href="{{ route('marketplace-orders.index', ['type' => 'outgoing']) }}"
       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
        {{ __("custom.My Orders") }}
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between md:gap-4">
            <input id="search" name="search" type="text"
                   placeholder="{{ __("custom.Search listings...") }}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#146356] focus:ring-4 focus:ring-indigo-100 md:max-w-sm">

            <select id="governorate" name="governorate"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition md:max-w-xs">
                <option value="">{{ __("custom.All governorates") }}</option>
                @foreach ($governorates as $key => $name)
                    <option value="{{ $key }}">{{ $name }}</option>
                @endforeach
            </select>

            <select id="pharmacy" name="pharmacy"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition md:max-w-xs">
                <option value="">{{ __("custom.All pharmacies") }}</option>
                @foreach ($pharmacies as $pharmacy)
                    <option value="{{ $pharmacy->id }}">{{ $pharmacy->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="loading" class="hidden px-6 py-3 text-sm text-indigo-600">{{ __("custom.Loading...") }}</div>

    <div id="marketplace-table">
        @include('user.marketplace.partials.table')
    </div>
</div>

@endsection

@push("scripts")

@if(session('error'))
    <script>
        Swal.fire({ icon: 'error', title: '{{ __("custom.Error!") }}', text: @json(session('error')), confirmButtonColor: '#146356' });
    </script>
@endif

<script>
$(document).ready(function () {
    let searchTimeout;

    function loadListings(url = "{{ route('marketplace.index') }}") {
        $('#loading').removeClass('hidden');
        $.ajax({
            url: url,
            type: 'GET',
            data: { search: $('#search').val(), pharmacy: $('#pharmacy').val(), governorate: $('#governorate').val() },
            success: function (response) { $('#marketplace-table').html(response); },
            error: function () { alert('{{ __("custom.Something went wrong.") }}'); },
            complete: function () { $('#loading').addClass('hidden'); }
        });
    }

    $('#search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadListings, 400);
    });

    $('#pharmacy, #governorate').on('change', function () { loadListings(); });

    $(document).on('click', '#marketplace-table .pagination a', function (e) {
        e.preventDefault();
        loadListings($(this).attr('href'));
    });
});
</script>
@endpush
