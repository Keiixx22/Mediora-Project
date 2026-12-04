@extends('layouts.panel')
@section('title', 'My Queue')
@section('content')
<h1>My Queue</h1>
<div class="grid gap-4 md:grid-cols-2">
    @forelse ($active as $a)
        <section class="card" data-status-url="{{ route('appointment.status', $a) }}">
            <p>{{ $a->doctor->user->name }}, {{ $a->date->format('d M Y') }}</p>
            <p class="font-mono text-mono-xl">{{ $a->code() }}</p>
            <p>Status: <strong data-f="status">{{ $a->label() }}</strong></p>
            <p>Now serving: <strong data-f="serving">-</strong></p>
            <p>Patients ahead: <strong data-f="ahead">{{ $a->patientsAhead() }}</strong></p>
            <p>Estimated wait: <strong data-f="wait">{{ $a->patientsAhead() * $a->doctor->minutes_per_patient }}</strong> minutes</p>
            @if ($a->date->isToday() && $a->status !== 'in_consultation' && $a->patientsAhead() <= config('mediora.alert_threshold'))
                <p class="mt-2 text-crimson">Your turn is near. Please head to the hospital.</p>
            @endif
        </section>
    @empty
        <p>No active booking. <a class="underline" href="{{ route('landing') }}#directory">Find a doctor</a></p>
    @endforelse
</div>
<h2>History</h2>
<div class="card overflow-x-auto"><table>
    <tr><th>Date</th><th>Number</th><th>Doctor</th><th>Status</th><th>Payment</th><th></th></tr>
    @foreach ($history as $a)
        <tr>
            <td>{{ $a->date->format('d M Y') }}</td><td>{{ $a->code() }}</td><td>{{ $a->doctor->user->name }}</td>
            <td>{{ $a->label() }}</td><td>{{ ucfirst($a->payment_status) }}</td>
            <td>@if ($a->cancellable())
                <form method="post" action="{{ route('appointment.cancel', $a) }}" onsubmit="return confirm('Cancel this booking?')">@csrf <button class="btn-alt">Cancel</button></form>
            @endif</td>
        </tr>
    @endforeach
</table></div>
@endsection

@push('scripts')
<script>
    // Refresh queue position every 15 seconds.
    const cards = document.querySelectorAll('[data-status-url]');
    const refresh = () => cards.forEach(async (card) => {
        const res = await fetch(card.dataset.statusUrl, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        card.querySelectorAll('[data-f]').forEach((el) => { el.textContent = data[el.dataset.f]; });
    });
    refresh();
    setInterval(refresh, 15000);
</script>
@endpush
