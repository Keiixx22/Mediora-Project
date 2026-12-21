<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Queue ticket {{ $a->code() }}</title>
<style>
    @page { margin: 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1b1b1b; }
    .wrap { border: 1px solid #cfd8d6; border-radius: 10px; padding: 0; }
    .head { background: #006b5f; color: #ffffff; padding: 14px 18px; border-radius: 10px 10px 0 0; }
    .head .brand { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
    .head .sub { font-size: 10px; opacity: .85; }
    .number { text-align: center; padding: 18px 0 6px; }
    .number .label { font-size: 10px; color: #5b6b68; text-transform: uppercase; letter-spacing: 2px; }
    .number .code { font-size: 54px; font-weight: bold; letter-spacing: 3px; font-family: DejaVu Sans Mono, monospace; }
    .number .date { font-size: 13px; font-weight: bold; margin-top: 2px; }
    table.info { width: 100%; border-collapse: collapse; margin: 12px 0 0; }
    table.info td { padding: 7px 18px; border-top: 1px solid #e3e9e8; vertical-align: top; }
    table.info td.k { width: 36%; color: #5b6b68; }
    table.info td.v { font-weight: bold; }
    .notes { padding: 10px 18px 6px; border-top: 1px dashed #9db0ac; margin-top: 8px; }
    .notes h4 { margin: 0 0 4px; font-size: 11px; }
    .notes ul { margin: 0; padding-left: 14px; color: #3d4a48; }
    .notes li { margin-bottom: 3px; }
    .foot { padding: 8px 18px 12px; font-size: 9px; color: #7a8a87; }
    .badge { display: inline-block; padding: 1px 7px; border-radius: 8px; background: #e0f2ef; color: #006b5f; font-size: 10px; }
    .ticket-qr { text-align: center; padding: 4px 0; font-size: 9px; color: #5b6b68; }
</style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div class="brand">MEDIORA</div>
        <div class="sub">Queue ticket</div>
    </div>

    <div class="number">
        <div class="label">Your queue number</div>
        <div class="code">{{ $a->code() }}</div>
        <div class="date">{{ $a->date->format('l, d F Y') }}</div>
    </div>

    <table class="info">
        <tr><td class="k">Patient</td><td class="v">{{ $a->patient->name }}</td></tr>
        <tr><td class="k">Doctor</td><td class="v">{{ $a->doctor->fullName() }}</td></tr>
        <tr><td class="k">Department</td><td class="v">{{ $a->doctor->department->name }}</td></tr>
        <tr><td class="k">Consultation hours</td><td class="v">{{ $a->doctor->shift_start }} - {{ $a->doctor->shift_end }} WIB</td></tr>
        <tr><td class="k">Estimated time</td><td class="v">around {{ $a->estimatedAt()->format('H:i') }} WIB</td></tr>
        <tr><td class="k">Fee</td><td class="v">Rp {{ number_format($a->fee, 0, ',', '.') }} <span class="badge">{{ ucfirst($a->payment_status) }}</span></td></tr>
        <tr><td class="k">Booking reference</td><td class="v">#{{ str_pad($a->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
    </table>

    @if ($a->status === 'booked')
        <div class="ticket-qr">
            <img src="{{ \App\Support\CheckInCode::image($a) }}" width="82" height="82" alt="Check-in QR code">
            <div>Scan at reception on your appointment date</div>
        </div>
    @endif

    <div class="notes">
        <h4>Before you come</h4>
        <ul>
            <li>Arrive at least 15 minutes before your estimated time and show this ticket at the registration desk.</li>
            <li>Bring a valid ID. The estimated time is only a guide; your real turn depends on the queue.</li>
            <li>Online cancellation is possible until {{ $a->startsAt()->subHours(config('mediora.cancel_cutoff_hours'))->format('d M Y, H:i') }} WIB.</li>
        </ul>
    </div>

    <div class="foot">
        Issued {{ now()->format('d M Y, H:i') }} WIB. Class project: payment is simulated and this is not an official receipt.
    </div>
</div>
</body>
</html>
