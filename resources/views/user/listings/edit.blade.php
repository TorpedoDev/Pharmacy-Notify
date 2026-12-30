@extends('user.layout.user')
@section("title" , __("custom.Edit Listing"))
@section("content")

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li><a href="{{ route('listings.index') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.My Listings") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.Edit Listing") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.Edit Listing") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $listing->medication_name }}</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <form method="POST" action="{{ route('listings.update', $listing) }}">
        @csrf
        @method('PUT')
        @include('user.listings.partials.form')
    </form>
</div>

@endsection
