<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Consultation result {{ $a->code() }}</title>
<style>
    @page { margin: 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1b1b1b; line-height: 1.45; }
    .head { background: #006b5f; color: #fff; padding: 14px 18px; }
    .head .brand { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
    .head .sub { font-size: 10px; }
    h3 { font-size: 12px; margin: 16px 0 4px; padding-bottom: 3px; border-bottom: 1px solid #cfd8d6; color: #006b5f; }
    table.info { width: 100%; border-collapse: collapse; }
    table.info td { padding: 4px 0; vertical-align: top; }
    table.info td.k { width: 28%; color: #5b6b68; }
    table.info td.v { font-weight: bold; }
    .box { border: 1px solid #e3e9e8; padding: 8px 10px; background: #fafcfc; }
    .warn { color: #b3261e; font-weight: bold; }
    .foot { margin-top: 22px; font-size: 9px; color: #7a8a87; border-top: 1px dashed #9db0ac; padding-top: 8px; }
</style>
</head>
<body>
<div class="head">
    <div class="brand">MEDIORA</div>
    <div class="sub">Consultation result</div>
</div>

<h3>Patient</h3>
<table class="info">
    <tr><td class="k">Name</td><td class="v">{{ $a->patient->name }}</td></tr>
    @if ($a->patient->birth_date)
        <tr><td class="k">Age / gender</td><td class="v">{{ $a->patient->birth_date->age }} years{{ $a->patient->gender ? ', '.ucfirst($a->patient->gender) : '' }}</td></tr>
    @endif
    <tr><td class="k">Email</td><td class="v">{{ $a->patient->email }}</td></tr>
</table>

<h3>Visit</h3>
<table class="info">
    <tr><td class="k">Date</td><td class="v">{{ $a->date->format('l, d F Y') }}</td></tr>
    <tr><td class="k">Doctor</td><td class="v">{{ $a->doctor->fullName() }}</td></tr>
    <tr><td class="k">Department</td><td class="v">{{ $a->doctor->department->name }}</td></tr>
    <tr><td class="k">Queue number</td><td class="v">{{ $a->code() }}</td></tr>
</table>

@if ($a->complaint || $a->allergies)
    <h3>Reported before the visit</h3>
    <table class="info">
        @if ($a->complaint)
            <tr><td class="k">Complaint</td><td>{!! nl2br(e($a->complaint)) !!}@if ($a->symptom_duration) <br>Duration: {{ $a->symptom_duration }}@endif</td></tr>
        @endif
        @if ($a->allergies)
            <tr><td class="k">Allergies</td><td class="warn">{{ $a->allergies }}</td></tr>
        @endif
    </table>
@endif

<h3>Consultation notes</h3>
<div class="box">{!! $a->consultation_notes ? nl2br(e($a->consultation_notes)) : '-' !!}</div>

<h3>Diagnosis</h3>
<div class="box">{!! $a->diagnosis ? nl2br(e($a->diagnosis)) : '-' !!}</div>

<h3>Prescription</h3>
<div class="box">{!! $a->prescription ? nl2br(e($a->prescription)) : '-' !!}</div>

<div class="foot">
    Generated electronically by MEDIORA on {{ now()->format('d M Y, H:i') }} WIB. This document contains private medical information.
    Class project: demo data only, not a valid medical document.
</div>
</body>
</html>
