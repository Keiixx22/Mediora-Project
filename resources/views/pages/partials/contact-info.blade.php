{{-- Emergency and call centre contact info. Variants: panel (default), box, notice, compact, landing. --}}
@php
    $contact = config('mediora.contact', []);
    $emergency = $contact['emergency'] ?? '119';
    $callCentre = $contact['call_centre'] ?? null;
    $hours = $contact['call_centre_hours'] ?? null;
    $emergencyHref = 'tel:' . preg_replace('/[^0-9+]/', '', $emergency);
    $callCentreHref = $callCentre ? 'tel:' . preg_replace('/[^0-9+]/', '', $callCentre) : null;
    $variant = $variant ?? 'panel';
@endphp

@if ($variant === 'landing')
    <a href="{{ $emergencyHref }}" class="af-contact-emergency">Emergency: {{ $emergency }}</a>
    @if ($callCentre)
        <a href="{{ $callCentreHref }}">Call Centre: {{ $callCentre }}</a>
    @endif
    @if ($hours)
        <span class="af-hours">{{ $hours }}</span>
    @endif
@elseif ($variant === 'box')
    <div class="mt-3 rounded-lg border border-light-outline-variant bg-snow-white p-3 flex flex-col gap-1 text-body-md">
        <p>
            Need help? Call Centre:
            @if ($callCentre)
                <a href="{{ $callCentreHref }}" class="text-light-primary font-medium hover:underline">{{ $callCentre }}</a>
                @if ($hours)<span class="text-light-on-surface-variant">({{ $hours }})</span>@endif
            @else
                <span class="text-light-on-surface-variant">contact the hospital front desk.</span>
            @endif
        </p>
        <p class="text-crimson">
            In an emergency, call <a href="{{ $emergencyHref }}" class="font-medium underline">{{ $emergency }}</a> or go to the nearest ER.
        </p>
    </div>
@elseif ($variant === 'notice')
    <div role="note" class="rounded-lg border border-red-200 bg-red-50 p-3 flex flex-col gap-1 text-body-md text-red-700">
        <p class="font-medium">This booking is not for medical emergencies.</p>
        <p>
            For chest pain, shortness of breath, or other urgent conditions, call Emergency at
            <a href="{{ $emergencyHref }}" class="font-medium underline">{{ $emergency }}</a>
            or go to the nearest emergency room (IGD) immediately.
        </p>
    </div>
@elseif ($variant === 'compact')
    <p class="text-center font-body text-label-sm text-light-on-surface-variant">
        Need help?
        @if ($callCentre)
            Call Centre: <a href="{{ $callCentreHref }}" class="text-light-primary font-medium hover:underline">{{ $callCentre }}</a>
            @if ($hours)<span class="text-light-outline">({{ $hours }})</span>@endif
        @else
            contact the hospital front desk.
        @endif
    </p>
@else
    <footer class="max-w-6xl mx-auto px-4 pb-8 pt-4 mt-4 border-t border-light-outline-variant font-body text-label-sm text-light-on-surface-variant">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p>
                Need help? Call Centre:
                @if ($callCentre)
                    <a href="{{ $callCentreHref }}" class="text-light-primary font-medium hover:underline">{{ $callCentre }}</a>
                    @if ($hours)<span class="text-light-outline">({{ $hours }})</span>@endif
                @else
                    contact the hospital front desk.
                @endif
            </p>
            <p class="text-crimson">
                Medical emergency? Call <a href="{{ $emergencyHref }}" class="font-medium underline">{{ $emergency }}</a> or go to the ER.
            </p>
        </div>
    </footer>
@endif
