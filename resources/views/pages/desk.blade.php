@extends('layouts.panel')
@section('title', 'Front desk')
@section('content')
<div class="dashboard-top flex items-center justify-between">
    <div>
        <p class="kicker">{{ $date->format('l, d M Y') }}</p>
        <h1>Front desk</h1>
    </div>
    <div class="flex flex-wrap gap-2">
        <a class="btn" href="{{ route('desk.scanner') }}">Scan QR ticket</a>
        <a class="btn-alt" href="{{ route('queue-display') }}" target="_blank" rel="noopener">Open waiting-room display</a>
    </div>
</div>
<form class="filter-form flex flex-wrap items-end">
    <label>Date<input class="field" type="date" name="date" value="{{ $date->toDateString() }}"></label>
    <label>Doctor<select class="field" name="doctor_id"><option value="">All</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor_id') == $d->id)>{{ $d->user->name }}</option>@endforeach
    </select></label>
    <button class="btn-alt">Filter</button>
</form>
<div class="metric-grid grid grid-cols-2 md:grid-cols-5 gap-3">
    @foreach ($stats as $label => $value)
        <div class="card min-w-0 {{ $label === 'Revenue' ? 'col-span-2 md:col-span-1' : '' }}">
            <p class="text-label-sm">{{ $label }}</p>
            <p class="font-mono {{ $label === 'Revenue' ? 'text-title-md break-words' : 'text-headline-md' }}">{{ $value }}</p>
        </div>
    @endforeach
</div>
<p class="mt-3 text-body-md">Patients per department: {{ $byDepartment->map(fn ($n, $name) => "$name $n")->join(', ') ?: 'none' }}</p>

<h2>Add walk-in</h2>
<form method="post" action="{{ route('desk.walkin') }}" class="card grid gap-3 md:grid-cols-3">
    @csrf
    <label>Doctor<select class="field" name="doctor_id">@foreach ($doctors as $d)<option value="{{ $d->id }}">{{ $d->user->name }} ({{ $d->capacity() }}/day)</option>@endforeach</select></label>
    <label>Date<input class="field" type="date" name="date" value="{{ today()->toDateString() }}" required></label>
    <label>Existing patient<select class="field" name="patient_id"><option value="">New patient</option>@foreach ($patients as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->email }})</option>@endforeach</select></label>
    <label>New patient name<input class="field" name="name" value="{{ old('name') }}"></label>
    <label>New patient email<input class="field" type="email" name="email" value="{{ old('email') }}"></label>
    <label>Phone<input class="field" name="phone" value="{{ old('phone') }}"></label>
    <label class="md:col-span-3">Override reason (only if the day is full or the doctor is off)<input class="field" name="override_reason"></label>
    <button class="btn md:col-span-3">Add to queue and record cash payment</button>
</form>

<h2>Appointments and billing</h2>
<div class="card overflow-x-auto"><table class="responsive-table" role="table">
    <thead><tr><th>Number</th><th>Patient</th><th>Doctor</th><th>Fee</th><th>Status / payment</th></tr></thead>
    <tbody>
    @forelse ($appointments as $a)
        <tr>
            <td class="font-mono" data-label="Number">{{ $a->code() }}</td>
            <td class="table-full" data-label="Patient">{{ $a->patient->name }}</td>
            <td class="table-full" data-label="Doctor">{{ $a->doctor->user->name }}</td>
            <td data-label="Fee">Rp {{ number_format($a->fee, 0, ',', '.') }}</td>
            <td class="table-full" data-label="Status / payment"><form method="post" action="{{ route('desk.update', $a) }}" class="flex flex-wrap gap-2">
                @csrf
                <select class="field !w-auto max-w-full" name="status" aria-label="Status">
                    @if ($a->status === 'in_consultation')<option selected>in_consultation</option>@endif
                    @foreach (['booked', 'checked_in', 'completed', 'cancelled', 'no_show'] as $s)<option @selected($a->status === $s)>{{ $s }}</option>@endforeach
                </select>
                <select class="field !w-auto max-w-full" name="payment_status" aria-label="Payment">
                    @foreach (['pending', 'paid', 'refunded'] as $s)<option @selected($a->payment_status === $s)>{{ $s }}</option>@endforeach
                </select>
                <button class="btn-alt">Save</button>
            </form></td>
        </tr>
    @empty
        <tr><td colspan="5">No appointments on this date.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
