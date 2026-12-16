@extends('layouts.panel')
@section('title', 'Patient History: ' . $patient->name)
@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <h1>{{ $patient->name }}</h1>
        <p class="text-body-md text-light-on-surface-variant">
            {{ $patient->email }}
            @if ($patient->birth_date) • {{ $patient->birth_date->age }} y @endif
            @if ($patient->gender) • {{ $patient->gender }} @endif
        </p>
    </div>
    <a href="{{ route('doctor') }}" class="btn-alt">Back to Queue</a>
</div>

<div class="card overflow-x-auto">
    <table>
        <thead>
            <tr><th>Date</th><th>Doctor &amp; Dept</th><th>Status</th><th>Complaint (intake)</th><th>Consultation Notes</th><th>Diagnosis</th><th>Prescription</th></tr>
        </thead>
        <tbody>
        @forelse ($history as $h)
            <tr>
                <td class="whitespace-nowrap">{{ $h->date->format('d M Y') }}</td>
                <td>{{ $h->doctor->fullName() }}<br><span class="text-label-sm text-light-on-surface-variant">{{ $h->doctor->department->name }}</span></td>
                <td>{{ $h->label() }}</td>
                <td class="whitespace-pre-line">{{ $h->complaint ?: '-' }}@if ($h->allergies)<br><span class="text-crimson text-label-sm">Allergies: {{ $h->allergies }}</span>@endif</td>
                <td class="whitespace-pre-line">{{ $h->consultation_notes ?: '-' }}</td>
                <td>{{ $h->diagnosis ?: '-' }}</td>
                <td class="whitespace-pre-line">{{ $h->prescription ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7">No medical history found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
