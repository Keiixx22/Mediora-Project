@extends('layouts.panel')
@section('title', 'My Queue')
@section('content')
<div class="visit-row mb-6">
    <div><p class="kicker">Patient dashboard</p><h1>My Queue</h1></div>
    @if($active->isNotEmpty())<a href="{{ route('landing') }}#directory" class="btn">Find a doctor</a>@endif
</div>
<div class="tickets">
    @forelse ($active as $a)
        @php($position = $positions[$a->id])
        <section class="card" data-status-url="{{ route('appointment.status', $a) }}" data-state="{{ $a->status }}" data-ahead="{{ $position['ahead'] }}">
            <div class="visit-row">
                <div><h2>{{ $a->doctor->user->name }}</h2><p class="subtext">{{ $a->date->format('l, d M Y') }}</p></div>
                <strong class="ticket-status" data-f="status">{{ $a->label() }}</strong>
            </div>
            <div class="ticket-body">
                <div><p class="kicker">Queue number</p><p class="ticket-code">{{ $a->code() }}</p></div>
                <dl>
                    <div><dt>Now serving</dt><dd data-f="serving">{{ $position['serving'] }}</dd></div>
                    <div><dt>Patients ahead</dt><dd data-f="ahead">{{ $position['ahead'] }}</dd></div>
                    <div><dt>Estimated wait</dt><dd><span data-f="wait">{{ $position['wait'] }}</span> min</dd></div>
                </dl>
            </div>
            @if (in_array($a->status, \App\Models\Appointment::WAITING))
                <div class="mt-3 rounded-lg bg-teal-tint text-teal-ink p-3" role="timer" data-countdown
                     data-start="{{ $a->startsAt()->toIso8601String() }}"
                     data-end="{{ $a->endsAt()->toIso8601String() }}"
                     data-now="{{ now()->toIso8601String() }}">
                    <p class="text-label-sm">Consultation starts {{ $a->startsAt()->format('D, d M') }} at {{ $a->doctor->shift_start }} WIB</p>
                    <p class="font-mono text-2xl" data-cd-text>--</p>
                </div>
            @endif
            @if (in_array($a->status, \App\Models\Appointment::WAITING))
                <p class="mt-2 text-crimson" data-near-msg{{ now()->gte($a->startsAt()) && now()->lt($a->endsAt()) && $position['ahead'] <= config('mediora.alert_threshold') ? '' : ' hidden' }}>Your turn is near. Please head to the hospital.</p>
            @endif
            <a class="btn-alt mt-3 w-fit" href="{{ route('appointment.ticket', $a) }}">Download ticket (PDF)</a>
            @if ($a->status === 'booked')
                <details class="mt-3 border-t border-light-outline-variant pt-3" data-ticket-qr>
                    <summary class="cursor-pointer font-label text-light-primary">Show check-in QR ticket</summary>
                    <div class="flex flex-col items-center gap-2 py-4">
                        <img class="rounded-lg border border-light-outline-variant bg-white" width="220" height="220"
                             src="{{ \App\Support\CheckInCode::image($a) }}" alt="QR code for check-in at reception">
                        <p class="text-body-sm text-center">Show this QR code to reception on your appointment date.</p>
                        <label class="w-full">Manual check-in code
                            <input class="field font-mono text-xs" readonly value="{{ \App\Support\CheckInCode::token($a) }}">
                        </label>
                    </div>
                </details>
            @endif
            @include('pages.partials.contact-info', ['variant' => 'box'])
        </section>
    @empty
        <div class="card no-visits">
            <svg aria-hidden="true" width="56" height="56" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><rect x="6" y="10" width="36" height="32" rx="6"/><path d="M14 6v9m20-9v9M7 20h34m-17 5v12m-6-6h12"/></svg>
            <h2>No active booking</h2>
            <p class="subtext">Book an appointment to see your ticket and estimated wait here.</p>
            <a class="btn" href="{{ route('landing') }}#directory">Find a doctor</a>
        </div>
    @endforelse
</div>
<h2>History</h2>
@if ($history->isEmpty())
    <p class="card subtext">You have no previous appointments.</p>
@else
<div class="card overflow-x-auto"><table class="responsive-table" role="table">
    <thead><tr><th>Date</th><th>Number</th><th>Doctor</th><th>Status</th><th>Payment</th><th>Consultation result</th><th>Action</th></tr></thead>
    <tbody>
    @foreach ($history as $a)
        <tr>
            <td data-label="Date">{{ $a->date->format('d M Y') }}</td><td data-label="Number">{{ $a->code() }}</td>
            <td class="table-full" data-label="Doctor">{{ $a->doctor->user->name }}</td>
            <td data-label="Status">{{ $a->label() }}</td><td data-label="Payment">{{ ucfirst($a->payment_status) }}</td>
            <td class="table-full" @if($a->resultReady()) data-label="Consultation result" @endif>
                @if ($a->resultReady())
                    <details class="text-body-md">
                        <summary class="cursor-pointer text-light-primary hover:underline">View result</summary>
                        <dl class="mt-2 grid gap-2 min-w-[240px] max-w-md">
                            @if ($a->consultation_notes)<div><dt class="text-label-sm">Consultation notes</dt><dd class="whitespace-pre-line">{{ $a->consultation_notes }}</dd></div>@endif
                            @if ($a->diagnosis)<div><dt class="text-label-sm">Diagnosis</dt><dd class="whitespace-pre-line">{{ $a->diagnosis }}</dd></div>@endif
                            @if ($a->prescription)<div><dt class="text-label-sm">Prescription</dt><dd class="whitespace-pre-line">{{ $a->prescription }}</dd></div>@endif
                        </dl>
                        <a class="btn-alt mt-2 w-fit" href="{{ route('appointment.result', $a) }}">Download PDF</a>
                    </details>
                @endif
            </td>
            <td class="table-full" @if($a->cancellable()) data-label="Action" @endif>@if ($a->cancellable())
                <form method="post" action="{{ route('appointment.cancel', $a) }}" onsubmit="return confirm('Cancel this booking?')">@csrf <button class="btn-alt">Cancel</button></form>
            @endif</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
@endsection

@push('scripts')
<script>
    // Refresh queue position every 15 seconds.
    const cards = document.querySelectorAll('[data-status-url]');
    const alertThreshold = @json(config('mediora.alert_threshold'));
    const refresh = () => cards.forEach(async (card) => {
        const res = await fetch(card.dataset.statusUrl, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        card.dataset.state = data.state;
        card.dataset.ahead = data.ahead;
        card.querySelectorAll('[data-f]').forEach((el) => { el.textContent = data[el.dataset.f]; });
        // Once the doctor has called this patient (or the booking ended) the countdown no longer applies.
        const cd = card.querySelector('[data-countdown]');
        if (cd) cd.hidden = !['booked', 'checked_in'].includes(data.state);
        const qr = card.querySelector('[data-ticket-qr]');
        if (qr) qr.hidden = data.state !== 'booked';
    });
    if (cards.length) {
        setInterval(() => { if (!document.hidden) refresh(); }, 15000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    }

    // Countdown to the doctor's start time. It runs on the server clock, so a wrong clock on the phone does not matter.
    const pad = (n) => String(n).padStart(2, '0');
    const countdowns = document.querySelectorAll('[data-countdown]');
    countdowns.forEach((el) => { el.dataset.offset = Date.parse(el.dataset.now) - Date.now(); });
    const tick = () => countdowns.forEach((el) => {
        const now = Date.now() + Number(el.dataset.offset);
        const start = Date.parse(el.dataset.start);
        const end = Date.parse(el.dataset.end);
        const text = el.querySelector('[data-cd-text]');
        const before = now < start;
        text.classList.toggle('text-2xl', before);
        text.classList.toggle('text-body-md', !before);

        if (before) {
            let s = Math.floor((start - now) / 1000);
            const d = Math.floor(s / 86400); s %= 86400;
            const h = Math.floor(s / 3600); s %= 3600;
            const m = Math.floor(s / 60); s %= 60;
            text.textContent = (d ? d + 'd ' : '') + pad(h) + 'h ' + pad(m) + 'm ' + pad(s) + 's';
        } else {
            text.textContent = now < end ? 'Consultation hours have started.' : 'Consultation hours have ended.';
        }
        const card = el.closest('section');
        const near = card.querySelector('[data-near-msg]');
        if (near) near.hidden = before || now >= end
            || !['booked', 'checked_in'].includes(card.dataset.state)
            || Number(card.dataset.ahead) > alertThreshold;
    });
    tick();
    if (countdowns.length) setInterval(tick, 1000);
</script>
@endpush
