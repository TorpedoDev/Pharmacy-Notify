@extends('user.layout.user')
@section("title" , __("custom.Add New Listing"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('listings.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.My Listings") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Add New Listing") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Add New Listing") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Offer a near-expiry medication to other pharmacies.") }}</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <form method="POST" action="{{ route('listings.store') }}">
        @csrf
        @include('user.listings.partials.form')
    </form>
</div>

@endsection
