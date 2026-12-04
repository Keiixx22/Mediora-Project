@extends('layouts.panel')
@section('title', 'Confirm booking')
@section('content')
<div class="card max-w-md mx-auto flex flex-col gap-3">
    <h1>{{ $doctor->user->name }}</h1>
    <p>{{ $doctor->department->name }}. {{ $doctor->dayNames() }}, {{ $doctor->shift_start }} to {{ $doctor->shift_end }} WIB.</p>
    @if ($date)
        <p>Next available date: <strong>{{ $date->format('l, d M Y') }}</strong></p>
        <p>Fee: <strong>Rp {{ number_format($doctor->fee, 0, ',', '.') }}</strong></p>
        <p class="text-body-md">Payment is simulated for this class project. No money is charged.</p>
        <form method="post" action="{{ route('book', $doctor) }}">
            @csrf
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <button class="btn w-full">Pay and confirm</button>
        </form>
    @else
        <p>No free date in the next 60 days.</p>
    @endif
</div>
@endsection
