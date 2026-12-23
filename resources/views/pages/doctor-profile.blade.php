@extends('layouts.panel')
@section('title', $doctor->fullName())
@section('content')
<div class="specialist">
    <a href="{{ route('landing') }}#directory" class="return-link">← Back to doctors</a>
    <article class="card">
        <div class="specialist-id">
            @if ($doctor->photo)
                <img src="{{ $doctor->photo }}" alt="">
            @else
                <span aria-hidden="true">{{ $doctor->initials() }}</span>
            @endif
            <div>
                <p class="kicker">{{ $doctor->department->name }}</p>
                <h1>{{ $doctor->fullName() }}</h1>
                @if ($doctor->license_number)<p class="subtext">{{ $doctor->license_number }}</p>@endif
            </div>
        </div>
        <div class="specialist-info">
            <section>
                <h2>Practice schedule</h2>
                <p>{{ $doctor->dayNames() }}</p>
                <p>{{ $doctor->shift_start }} – {{ $doctor->shift_end }} WIB</p>
            </section>
            <section>
                <h2>Consultation fee</h2>
                <p class="fee">Rp {{ number_format($doctor->fee, 0, ',', '.') }}</p>
                <p class="subtext">About {{ $doctor->minutes_per_patient }} minutes per visit</p>
            </section>
        </div>
        <div class="visit-row">
            @if ($nextDate)
                <p>Next available date<br><strong>{{ $nextDate->format('l, d M Y') }}</strong></p>
                @if(!auth()->check() || auth()->user()->role === 'patient')
                    <a href="{{ route('book', $doctor) }}" class="btn">Book appointment</a>
                @endif
            @else
                <p>No free date in the next 60 days.</p>
            @endif
        </div>
    </article>
</div>
@endsection
