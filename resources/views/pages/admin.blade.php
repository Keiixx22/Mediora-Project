@extends('layouts.panel')
@section('title', 'Manage')
@section('content')
<div class="dashboard-top flex items-center justify-between">
    <div><p class="kicker">Administration</p><h1>Hospital management</h1></div>
    <a class="btn" href="{{ route('admin.analytics') }}">View analytics</a>
</div>
<h2>Departments</h2>
<div class="card flex flex-col gap-2">
    @foreach ($departments as $dep)
        <div class="flex flex-wrap gap-2">
            <form method="post" action="{{ route('admin.department', $dep) }}" class="flex w-full min-w-0 gap-2 sm:flex-1">@csrf <input class="field min-w-0 flex-1" name="name" value="{{ $dep->name }}" aria-label="Department name"> <button class="btn-alt shrink-0">Rename</button></form>
            <form method="post" action="{{ route('admin.department.delete', $dep) }}" onsubmit="return confirm('Delete?')">@csrf @method('delete') <button class="btn-alt">Delete</button></form>
        </div>
    @endforeach
    <form method="post" action="{{ route('admin.department') }}" class="flex w-full min-w-0 gap-2 sm:max-w-md">@csrf <input class="field min-w-0 flex-1" name="name" placeholder="New department" aria-label="New department" required> <button class="btn shrink-0">Add</button></form>
</div>

<h2>Doctors and schedules</h2>
@foreach ($doctors as $d)
    <details class="card mb-3">
        <summary>{{ $d->user->name }}: {{ $d->department->name }}, {{ $d->dayNames() }}, {{ $d->capacity() }} patients per day</summary>
        @include('pages.partials.doctor-form', ['doctor' => $d])
        <form method="post" action="{{ route('admin.leave', $d) }}" class="flex flex-wrap items-end gap-2 mt-4">@csrf
            <label>Leave date<input class="field" type="date" name="date" required></label> <button class="btn-alt">Add leave</button>
            <span class="text-body-md">{{ $d->leaves->map(fn ($l) => $l->date->format('d M'))->join(', ') }}</span>
        </form>
        <form method="post" action="{{ route('admin.doctor.delete', $d) }}" class="mt-3" onsubmit="return confirm('Delete this doctor?')">@csrf @method('delete') <button class="btn-alt">Delete doctor</button></form>
    </details>
@endforeach
<details class="card"><summary>Add doctor</summary>@include('pages.partials.doctor-form', ['doctor' => null])</details>

<h2>Patients</h2>
@foreach ($patients as $p)
    <details class="card mb-2">
        <summary>{{ $p->name }} ({{ $p->appointments_count }} appointments)</summary>
        <form method="post" action="{{ route('admin.patient', $p) }}" class="flex flex-wrap items-end gap-2 mt-3">@csrf
            <label>Name<input class="field" name="name" value="{{ $p->name }}"></label>
            <label>Email<input class="field" name="email" value="{{ $p->email }}"></label>
            <label>Phone<input class="field" name="phone" value="{{ $p->phone }}"></label>
            <button class="btn-alt">Save</button>
        </form>
        <form method="post" action="{{ route('admin.patient.delete', $p) }}" class="mt-2" onsubmit="return confirm('Delete this patient?')">@csrf @method('delete') <button class="btn-alt">Delete</button></form>
    </details>
@endforeach
@endsection
