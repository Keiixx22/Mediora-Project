@extends('layouts.panel')
@section('title', 'Confirm booking')
@section('content')
<div class="booking-layout">
    <aside class="card booking-summary">
        <p class="kicker">Appointment</p>
        <h1>{{ $doctor->user->name }}</h1>
        <p class="subtext">{{ $doctor->department->name }}</p>
        <dl>
            <dt>Practice schedule</dt>
            <dd>{{ $doctor->dayNames() }}<br>{{ $doctor->shift_start }} – {{ $doctor->shift_end }} WIB</dd>
            @if ($date)
                <dt>Next available date</dt>
                <dd>{{ $date->format('l, d M Y') }}</dd>
                <dt>Consultation fee</dt>
                <dd class="fee">Rp {{ number_format($doctor->fee, 0, ',', '.') }}</dd>
            @endif
        </dl>
        <a class="return-link" href="{{ route('landing') }}#directory">← Choose another doctor</a>
    </aside>
    @if ($date)
        <form method="post" action="{{ route('book', $doctor) }}" class="booking-form">
            @csrf
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            <fieldset class="card grid gap-4">
                <legend>Patient details</legend>
                <p class="text-body-md text-light-on-surface-variant">Filled in from your account. You can update your phone number and address here.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label>Full name<input class="field bg-light-surface-container" value="{{ $patient->name }}" readonly></label>
                    <label>Email<input class="field bg-light-surface-container" type="email" value="{{ $patient->email }}" readonly></label>
                </div>
                <label>Phone number
                    <input class="field" type="tel" name="phone" value="{{ old('phone', $patient->phone) }}" placeholder="e.g. 0812xxxxxxx" required>
                </label>
                @if (filled(config('mediora.fonnte_token')))
                    <label class="text-body-md">
                        <input type="checkbox" name="whatsapp" value="1" @checked(old('whatsapp'))>
                        Send booking reminders and queue updates to this number via WhatsApp.
                        Fonnte will receive my number and messages for this booking.
                    </label>
                @endif
                <label>Address
                    <textarea class="field" name="address" rows="2" maxlength="500" placeholder="Street, district, city" required>{{ old('address', $patient->address) }}</textarea>
                </label>
            </fieldset>

            @include('pages.partials.contact-info', ['variant' => 'notice'])

            <fieldset class="card grid gap-4">
                <legend>Health information</legend>
                <p class="text-body-md text-light-on-surface-variant">This helps the doctor prepare before your visit.</p>
                <label>Main complaint / symptoms
                    <textarea class="field" name="complaint" rows="3" minlength="5" maxlength="2000" placeholder="e.g. Chest tightness when climbing stairs, shortness of breath at night" required>{{ old('complaint') }}</textarea>
                </label>
                <label>How long have you had these symptoms?
                    <input class="field" name="symptom_duration" maxlength="50" value="{{ old('symptom_duration') }}" placeholder="e.g. 3 days, 2 weeks">
                </label>
                <label>Medical history (optional)
                    <textarea class="field" name="medical_history" rows="2" maxlength="2000" placeholder="Past illnesses, surgeries, chronic conditions (diabetes, hypertension...)">{{ old('medical_history') }}</textarea>
                </label>
                <label>Allergies (optional)
                    <input class="field" name="allergies" maxlength="255" value="{{ old('allergies') }}" placeholder="Drugs, food, etc. Leave empty if none">
                </label>
                <label>Medicines you are taking now (optional)
                    <textarea class="field" name="current_medications" rows="2" maxlength="2000" placeholder="Name and dose, if you know it">{{ old('current_medications') }}</textarea>
                </label>
            </fieldset>

            <p class="text-body-md">Payment is simulated for this class project. No money is charged.</p>
            <button class="btn w-full">Pay and confirm</button>
        </form>
    @else
        <p class="card">No free date in the next 60 days.</p>
    @endif
</div>
@endsection
