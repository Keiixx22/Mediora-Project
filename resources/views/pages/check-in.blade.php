@extends('layouts.panel')
@section('title', 'QR Check-in')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-label-sm text-light-on-surface-variant">Front desk &middot; {{ today()->format('D, d M Y') }}</p>
        <h1 class="!mb-2">Patient check-in</h1>
        <p class="text-body-md text-light-on-surface-variant">Scan a patient's ticket to confirm their arrival for today's consultation.</p>
    </div>
    <a class="btn-alt" href="{{ route('desk') }}">Back to front desk</a>
</div>
<div class="grid gap-5 md:grid-cols-2 mt-6">
    <section class="card">
        <h2 class="!mt-0 !mb-2">Scan ticket</h2>
        <p class="text-body-sm text-light-on-surface-variant mb-4">Use a camera, upload a ticket image, or scan with a USB QR reader.</p>
        <div class="relative rounded-xl bg-obsidian overflow-hidden aspect-video flex items-center justify-center">
            <video id="ticket-camera" class="w-full h-full object-cover" autoplay muted playsinline hidden></video>
            <div id="camera-placeholder" class="text-white text-center px-5">
                <span class="font-mono text-mono-lg">[ + ]</span>
                <p class="mt-2">Camera ready to start</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 mt-4">
            <button type="button" id="camera-start" class="btn">Start camera</button>
            <button type="button" id="camera-stop" class="btn-alt" disabled>Stop camera</button>
            <label class="btn-alt cursor-pointer !flex-row">Upload image
                <input type="file" id="qr-file" accept="image/*" class="sr-only">
            </label>
        </div>
        <p class="text-body-sm mt-3" id="scanner-status" role="status">Camera access requires localhost or HTTPS.</p>
    </section>
    <section class="card">
        <h2 class="!mt-0 !mb-2">Confirm arrival</h2>
        <p class="text-body-sm text-light-on-surface-variant">A successful check-in updates the existing booking and records the arrival time.</p>
        <form method="post" action="{{ route('desk.checkin') }}" class="grid gap-4 mt-5" id="check-in-form">
            @csrf
            <label>Ticket code
                <input class="field font-mono" id="ticket-token" name="token" autocomplete="off" maxlength="100"
                       placeholder="MDR1.…" required>
            </label>
            <button class="btn w-fit">Confirm check-in</button>
        </form>
    </section>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/vendor/jsQR.js') }}" defer></script>
<script src="{{ asset('js/check-in.js') }}?v={{ filemtime(public_path('js/check-in.js')) }}" defer></script>
@endpush
