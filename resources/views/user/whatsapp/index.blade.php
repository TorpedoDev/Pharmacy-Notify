@extends("user.layout.user")
@section("title" , __("custom.WhatsApp"))
@section("content")

@php
    $status = $session['status'] ?? 'unavailable';
    $statusStyle = [
        'connected'   => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'qr'          => 'border-amber-200 bg-amber-50 text-amber-900',
        'connecting'  => 'border-amber-200 bg-amber-50 text-amber-900',
        'disconnected'=> 'border-slate-200 bg-white text-slate-800',
        'unavailable' => 'border-red-200 bg-red-50 text-red-900',
    ][$status] ?? 'border-slate-200 bg-white text-slate-800';
    $badge = [
        'sent'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
        'failed'  => 'bg-red-50 text-red-700 border-red-200',
    ];
@endphp

<nav class="mb-6 flex items-center text-sm" aria-label="Breadcrumb">
    <ol class="flex items-center gap-2">
        <li><a href="{{ route('dashboard') }}" class="font-medium text-slate-500 transition hover:text-indigo-600">{{ __("custom.Dashboard") }}</a></li>
        <li class="text-slate-300">/</li>
        <li class="font-semibold text-slate-800">{{ __("custom.WhatsApp") }}</li>
    </ol>
</nav>

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __("custom.WhatsApp") }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __("custom.Link your pharmacy's WhatsApp number so patients receive their dosage instructions automatically.") }}</p>
</div>

@if (session('success'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif

<div id="wa-card" class="mb-6 rounded-2xl border p-6 {{ $statusStyle }}">
    <div id="wa-connected" class="{{ $status === 'connected' ? '' : 'hidden' }}">
        <p class="text-lg font-bold">{{ __("custom.WhatsApp is linked") }}</p>
        <p class="mt-1 text-sm">{{ __("custom.Number") }}: <strong dir="ltr" id="wa-phone">{{ $session['phone'] ?? '' }}</strong></p>
        <form method="POST" action="{{ route('whatsapp-session.disconnect') }}" class="mt-4"
              onsubmit="return confirm(@json(__('custom.Disconnect WhatsApp? Messages will stop until you link it again.')))">
            @csrf @method('DELETE')
            <button class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">{{ __("custom.Disconnect") }}</button>
        </form>
    </div>

    <div id="wa-qr" class="{{ in_array($status, ['qr', 'connecting']) ? '' : 'hidden' }}">
        <p class="text-lg font-bold">{{ __("custom.Scan the code with your phone") }}</p>
        <ol class="mt-2 list-decimal ps-5 text-sm space-y-1">
            <li>{{ __("custom.Open WhatsApp on the pharmacy phone") }}</li>
            <li>{{ __("custom.Go to Settings, then Linked devices, then Link a device") }}</li>
            <li>{{ __("custom.Point the phone at this code") }}</li>
        </ol>
        <div class="mt-4 flex h-[300px] w-[300px] items-center justify-center rounded-xl border bg-white">
            <img id="wa-qr-img" src="{{ $session['qr_image'] ?? '' }}" alt="QR" class="h-[300px] w-[300px] {{ empty($session['qr_image']) ? 'hidden' : '' }}">
            <span id="wa-qr-wait" class="text-sm text-slate-500 {{ empty($session['qr_image']) ? '' : 'hidden' }}">{{ __("custom.Preparing the code...") }}</span>
        </div>
    </div>

    <div id="wa-off" class="{{ $status === 'disconnected' ? '' : 'hidden' }}">
        <p class="text-lg font-bold">{{ __("custom.WhatsApp is not linked") }}</p>
        <p class="mt-1 text-sm text-slate-600">{{ __("custom.Messages are sent from your own number, like WhatsApp Web. The phone must stay connected to the internet.") }}</p>
        <form method="POST" action="{{ route('whatsapp-session.start') }}" class="mt-4">
            @csrf
            <button class="rounded-lg bg-[#146356] px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90">{{ __("custom.Link WhatsApp") }}</button>
        </form>
    </div>

    <div id="wa-down" class="{{ $status === 'unavailable' ? '' : 'hidden' }}">
        <p class="text-lg font-bold">{{ __("custom.The WhatsApp service is not running right now, try again in a moment") }}</p>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white">
    <div class="border-b border-slate-200 px-6 py-4">
        <h2 class="font-bold text-slate-900">{{ __("custom.Latest messages") }}</h2>
    </div>
    @forelse ($messages as $m)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-3 last:border-0">
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-900">{{ $m->patient?->name ?? '—' }} · <span dir="ltr">{{ $m->to_phone }}</span></p>
                <p class="text-xs text-slate-500">{{ __('custom.whatsapp_type_' . $m->type) }} · {{ $m->created_at->format('Y-m-d H:i') }}
                    @if ($m->status === 'failed' && $m->error_code)
                        · {{ __('custom.whatsapp_error_' . $m->error_code) !== 'custom.whatsapp_error_' . $m->error_code ? __('custom.whatsapp_error_' . $m->error_code) : $m->error_code }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="rounded-full border px-2.5 py-1 text-xs font-semibold {{ $badge[$m->status] }}">{{ __('custom.whatsapp_status_' . $m->status) }}</span>
                @if ($m->status === 'failed')
                    <form method="POST" action="{{ route('whatsapp-messages.resend', $m) }}">
                        @csrf
                        <button class="text-sm font-semibold text-indigo-600 hover:underline">{{ __("custom.Resend") }}</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <p class="px-6 py-8 text-center text-sm text-slate-500">{{ __("custom.No messages yet") }}</p>
    @endforelse
</div>

@push('scripts')
<script>
(function () {
    var current = @json($status);
    var url = @json(route('whatsapp-session.status'));
    var ids = { connected: 'wa-connected', qr: 'wa-qr', connecting: 'wa-qr', disconnected: 'wa-off', unavailable: 'wa-down' };

    function show(state) {
        ['wa-connected', 'wa-qr', 'wa-off', 'wa-down'].forEach(function (id) {
            document.getElementById(id).classList.toggle('hidden', id !== ids[state]);
        });
    }

    function tick() {
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (s) {
                if (s.status === 'connected' && current !== 'connected') { window.location.reload(); return; }
                current = s.status;
                show(s.status);
                var img = document.getElementById('wa-qr-img');
                var wait = document.getElementById('wa-qr-wait');
                if (s.qr_image) { img.src = s.qr_image; img.classList.remove('hidden'); wait.classList.add('hidden'); }
            })
            .catch(function () {});
    }

    // Only poll while linking (a QR is on screen or the session is starting)
    setInterval(function () {
        if (current === 'qr' || current === 'connecting') tick();
    }, 3000);
})();
</script>
@endpush

@endsection
