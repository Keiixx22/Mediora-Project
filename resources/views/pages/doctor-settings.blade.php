@extends('layouts.panel')
@section('title', 'Doctor Settings')
@section('content')
<div class="dashboard-top flex items-center justify-between">
    <h1>Schedule, Leave &amp; Profile</h1>
    <a href="{{ route('doctor') }}" class="btn-alt">Back to Queue</a>
</div>

<div class="grid gap-6 md:grid-cols-2">
    <!-- Kelola Jadwal -->
    <div class="card">
        <h2>My Schedule</h2>
        <form method="post" action="{{ route('doctor.schedule') }}" class="grid gap-3 mt-3">
            @csrf
            <fieldset class="flex flex-wrap gap-3 text-body-md">
                <legend class="text-label-sm">Work days</legend>
                @foreach (\App\Models\Doctor::DAYS as $n => $day)
                    <label class="!flex-row items-center">
                        <input type="checkbox" name="work_days[]" value="{{ $n }}" @checked(in_array($n, $doctor->work_days ?? []))> {{ $day }}
                    </label>
                @endforeach
            </fieldset>
            <div class="grid grid-cols-2 gap-3">
                <label>Shift start<input class="field" type="time" name="shift_start" value="{{ $doctor->shift_start }}" required></label>
                <label>Shift end<input class="field" type="time" name="shift_end" value="{{ $doctor->shift_end }}" required></label>
            </div>
            <label>Minutes per patient<input class="field" type="number" name="minutes_per_patient" min="5" max="240" value="{{ $doctor->minutes_per_patient }}" required></label>
            <button class="btn">Save Schedule</button>
        </form>
    </div>

    <!-- Kelola Cuti -->
    <div class="card">
        <h2>My Leaves</h2>
        <form method="post" action="{{ route('doctor.leave') }}" class="grid gap-3 mt-3">
            @csrf
            <label>Leave date<input class="field" type="date" name="date" min="{{ today()->toDateString() }}" required></label>
            <label>Reason (optional)<input class="field" name="reason" maxlength="255" placeholder="e.g. Conference / Personal"></label>
            <button class="btn">Add Leave</button>
        </form>
        <div class="mt-4">
            <h3 class="text-label-sm mb-2">Upcoming Leaves</h3>
            @forelse ($leaves as $l)
                <div class="flex items-center justify-between py-2 border-t border-light-outline-variant text-body-md">
                    <span>{{ $l->date->format('d M Y') }} @if($l->reason) — {{ $l->reason }} @endif</span>
                    <form method="post" action="{{ route('doctor.leave.delete', $l) }}">
                        @csrf @method('DELETE')
                        <button class="btn-alt text-label-sm">Remove</button>
                    </form>
                </div>
            @empty
                <p class="text-body-md text-light-on-surface-variant">No upcoming leaves.</p>
            @endforelse
        </div>
    </div>

    <!-- Ganti Profil -->
    <div class="card">
        <h2>Profile</h2>
        <form method="post" action="{{ route('doctor.profile') }}" class="grid gap-3 mt-3">
            @csrf
            <label>Full Name<input class="field" name="name" value="{{ $doctor->user->name }}" required></label>
            <label>Email<input class="field" type="email" name="email" value="{{ $doctor->user->email }}" required></label>
            <label>Title / Gelar<input class="field" name="title" maxlength="50" value="{{ $doctor->title }}"></label>
            <label>License Number (SIP)<input class="field" name="license_number" maxlength="100" value="{{ $doctor->license_number }}"></label>
            <label>Photo URL<input class="field" name="photo" maxlength="255" value="{{ $doctor->photo }}"></label>
            <button class="btn">Update Profile</button>
        </form>
    </div>

    <!-- Ganti Password -->
    <div class="card">
        <h2>Change Password</h2>
        <form method="post" action="{{ route('doctor.password') }}" class="grid gap-3 mt-3">
            @csrf
            <label>Current Password<input class="field" type="password" name="current_password" required></label>
            <label>New Password<input class="field" type="password" name="password" minlength="8" required></label>
            <label>Confirm New Password<input class="field" type="password" name="password_confirmation" minlength="8" required></label>
            <button class="btn">Change Password</button>
        </form>
    </div>
</div>
@endsection
