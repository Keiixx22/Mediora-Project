@extends('layouts.panel')
@section('title', 'Today's queue')
@section('content')
<h1>{{ $doctor->user->name }}: {{ today()->format('d M Y') }}</h1>
<form method="post" action="{{ route('doctor.next') }}" class="mb-4">@csrf <button class="btn">Call next</button></form>
<div class="card overflow-x-auto"><table>
    <tr><th>Number</th><th>Patient</th><th>Status</th><th>Action</th></tr>
    @forelse ($today as $a)
        <tr>
            <td class="font-mono">{{ $a->code() }}</td>
            <td>{{ $a->patient->name }}@if ($a->patient->birth_date), {{ $a->patient->birth_date->age }} y, {{ $a->patient->gender }}@endif</td>
            <td>{{ $a->label() }}</td>
            <td class="flex flex-wrap gap-2">
                @foreach (['completed' => 'Done', 'no_show' => 'No-show'] as $status => $text)
                    @if ($a->status === 'in_consultation' || ($status === 'no_show' && in_array($a->status, \App\Models\Appointment::WAITING)))
                        <form method="post" action="{{ route('doctor.update', $a) }}">@csrf <button class="btn-alt" name="status" value="{{ $status }}">{{ $text }}</button></form>
                    @endif
                @endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="4">No patients today.</td></tr>
    @endforelse
</table></div>
<h2>Upcoming</h2>
<div class="card overflow-x-auto"><table>
    @forelse ($upcoming as $a)<tr><td>{{ $a->date->format('d M Y') }}</td><td>{{ $a->code() }}</td><td>{{ $a->patient->name }}</td></tr>
    @empty<tr><td>None.</td></tr>@endforelse
</table></div>
@endsection
