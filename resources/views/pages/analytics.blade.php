@extends('layouts.panel')
@section('title', 'Analytics')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div>
        <p class="kicker">Administration</p>
        <h1 class="!mb-1">Hospital analytics</h1>
        <p class="text-body-md text-light-on-surface-variant">Appointment volume, waiting time and recorded revenue.</p>
    </div>
    <form class="flex flex-wrap items-end gap-2" method="get" action="{{ route('admin.analytics') }}">
        <label>From<input class="field" type="date" name="from" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
        <label>To<input class="field" type="date" name="to" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
        <button class="btn">Apply dates</button>
    </form>
</div>
<div class="metric-grid grid grid-cols-2 lg:grid-cols-4 gap-3">
    <section class="card">
        <p class="text-label-sm text-light-on-surface-variant">Appointments</p>
        <p class="font-mono text-headline-lg mt-3">{{ number_format($total) }}</p>
        <p class="text-body-sm mt-1">{{ number_format($completed) }} completed</p>
    </section>
    <section class="card">
        <p class="text-label-sm text-light-on-surface-variant">Average wait</p>
        <p class="font-mono text-headline-lg mt-3">{{ $averageWait === null ? '—' : $averageWait.'m' }}</p>
        <p class="text-body-sm mt-1">{{ $waitSamples }} measured check-ins</p>
    </section>
    <section class="card">
        <p class="text-label-sm text-light-on-surface-variant">Recorded revenue</p>
        <p class="font-mono text-title-md mt-3">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
        <p class="text-body-sm mt-1">Paid, non-cancelled appointments</p>
    </section>
    <section class="card">
        <p class="text-label-sm text-light-on-surface-variant">Cancellation rate</p>
        <p class="font-mono text-headline-lg mt-3">{{ number_format($cancellationRate, 1) }}%</p>
        <p class="text-body-sm mt-1">{{ number_format($cancelled) }} cancelled</p>
    </section>
</div>

<div class="grid gap-5 lg:grid-cols-2 mt-6">
    <section class="card overflow-hidden">
        <h2 class="!mt-0 !mb-1">Appointments by day</h2>
        <p class="text-body-sm text-light-on-surface-variant">All appointment statuses</p>
        @php($maxDaily = max(1, $days->max('total')))
        <div class="overflow-x-auto mt-5">
            <div class="flex items-end gap-2 h-52 min-w-max" role="list" aria-label="Daily appointment counts">
                @foreach($days as $day)
                    <div class="flex flex-col items-center justify-end w-12 h-full shrink-0" role="listitem" aria-label="{{ $day['date'] }}: {{ $day['total'] }} appointments">
                        <span class="text-xs font-mono mb-1">{{ $day['total'] }}</span>
                        <div data-bar="y" class="w-7 rounded-t bg-medical-teal" style="height: {{ $day['total'] ? max(3, 76 * $day['total'] / $maxDaily) : 1 }}%"></div>
                        <span class="text-xs text-center text-light-on-surface-variant mt-2 whitespace-nowrap">{{ $day['date'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section class="card">
        <h2 class="!mt-0 !mb-1">Busiest departments</h2>
        <p class="text-body-sm text-light-on-surface-variant">Appointments excluding cancellations</p>
        @php($maxDepartment = max(1, $departments->max('total')))
        <div class="grid gap-4 mt-5">
            @forelse($departments as $department)
                <div>
                    <div class="flex justify-between text-body-sm mb-1"><span>{{ $department->name }}</span><span class="font-mono">{{ $department->total }}</span></div>
                    <div class="rounded-full bg-teal-tint h-3 overflow-hidden">
                        <div data-bar="x" class="rounded-full bg-light-primary h-full" style="width: {{ 100 * $department->total / $maxDepartment }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-body-md text-light-on-surface-variant py-8">No appointments in this date range.</p>
            @endforelse
        </div>
    </section>
</div>
<p class="text-body-sm text-light-on-surface-variant mt-4">Average wait is measured from recorded arrival to the doctor's call. Visits without both timestamps are excluded.</p>
@endsection
