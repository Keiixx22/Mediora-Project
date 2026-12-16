@extends('layouts.panel')
@section('title', "Today's queue")
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <h1>{{ $doctor->fullName() }}: {{ today()->format('d M Y') }}</h1>
        <p class="text-body-md text-light-on-surface-variant">{{ $doctor->department->name }} • Live queue auto-updates every 5s</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('doctor.settings') }}" class="btn-alt">Schedule, Leave &amp; Profile</a>
        <button type="button" id="call-next-btn" class="btn">Call next</button>
    </div>
</div>

<div id="live-alert" class="hidden mb-4 p-3 rounded-lg bg-teal-tint text-teal-ink text-body-md"></div>

<div class="card overflow-x-auto">
    <table>
        <thead>
            <tr><th>Number</th><th>Patient</th><th>Status</th><th>Medical Record</th><th>Action</th></tr>
        </thead>
        <tbody id="queue-tbody">
        @forelse ($today as $a)
            <tr>
                <td class="font-mono">{{ $a->code() }}</td>
                <td>
                    <a href="{{ route('doctor.patient', $a->patient_id) }}" class="text-light-primary hover:underline font-medium">{{ $a->patient->name }}</a>
                    @if ($a->patient->birth_date), {{ $a->patient->birth_date->age }} y, {{ $a->patient->gender }}@endif
                    @if ($a->complaint)
                        <details class="mt-1 text-body-md">
                            <summary class="cursor-pointer text-light-primary hover:underline">Intake form</summary>
                            <dl class="mt-1 grid gap-1 min-w-[240px]">
                                <div><dt class="text-label-sm">Complaint</dt><dd class="whitespace-pre-line">{{ $a->complaint }}</dd></div>
                                @if ($a->symptom_duration)<div><dt class="text-label-sm">Duration</dt><dd>{{ $a->symptom_duration }}</dd></div>@endif
                                @if ($a->medical_history)<div><dt class="text-label-sm">History</dt><dd class="whitespace-pre-line">{{ $a->medical_history }}</dd></div>@endif
                                @if ($a->allergies)<div><dt class="text-label-sm text-crimson">Allergies</dt><dd class="text-crimson">{{ $a->allergies }}</dd></div>@endif
                                @if ($a->current_medications)<div><dt class="text-label-sm">Current medicines</dt><dd class="whitespace-pre-line">{{ $a->current_medications }}</dd></div>@endif
                                @if ($a->patient->phone)<div><dt class="text-label-sm">Phone</dt><dd>{{ $a->patient->phone }}</dd></div>@endif
                            </dl>
                        </details>
                    @endif
                </td>
                <td>{{ $a->label() }}</td>
                <td>
                    <details class="text-body-md">
                        <summary class="cursor-pointer text-light-primary hover:underline">
                            {{ $a->diagnosis ? 'Edit Notes / Rx' : 'Add Notes / Rx' }}
                        </summary>
                        <form method="post" action="{{ route('doctor.notes', $a) }}" class="mt-2 flex flex-col gap-2 min-w-[260px]">
                            @csrf
                            <label class="text-label-sm">Consultation Notes
                                <textarea class="field" name="consultation_notes" rows="2" placeholder="Symptoms, exam findings...">{{ $a->consultation_notes }}</textarea>
                            </label>
                            <label class="text-label-sm">Diagnosis
                                <input class="field" name="diagnosis" value="{{ $a->diagnosis }}" placeholder="e.g. Acute bronchitis">
                            </label>
                            <label class="text-label-sm">Prescription (Resep)
                                <textarea class="field" name="prescription" rows="2" placeholder="Medication, dosage...">{{ $a->prescription }}</textarea>
                            </label>
                            <button class="btn w-fit">Save Record</button>
                        </form>
                    </details>
                </td>
                <td class="flex flex-wrap gap-2">
                    @foreach (['completed' => 'Done', 'no_show' => 'No-show'] as $status => $text)
                        @if ($a->status === 'in_consultation' || ($status === 'no_show' && in_array($a->status, \App\Models\Appointment::WAITING)))
                            <button type="button" class="btn-alt js-status-btn" data-url="{{ route('doctor.update', $a) }}" data-status="{{ $status }}">{{ $text }}</button>
                        @endif
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No patients today.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2>Upcoming</h2>
<div class="card overflow-x-auto"><table>
    @forelse ($upcoming as $a)
        <tr>
            <td>{{ $a->date->format('d M Y') }}</td>
            <td class="font-mono">{{ $a->code() }}</td>
            <td><a href="{{ route('doctor.patient', $a->patient_id) }}" class="text-light-primary hover:underline">{{ $a->patient->name }}</a></td>
        </tr>
    @empty
        <tr><td>None.</td></tr>
    @endforelse
</table></div>

<script>
(function () {
    const csrf = '{{ csrf_token() }}';
    const tbody = document.getElementById('queue-tbody');
    const alertBox = document.getElementById('live-alert');
    const callNextBtn = document.getElementById('call-next-btn');

    function showAlert(msg) {
        if (!msg) return;
        alertBox.textContent = msg;
        alertBox.classList.remove('hidden');
        setTimeout(() => alertBox.classList.add('hidden'), 4000);
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function renderRows(items) {
        // Skip auto-re-render while doctor is typing inside a medical record form
        if (tbody.querySelector('details[open]')) return;

        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="5">No patients today.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map(a => {
            const ageGender = a.patient_age ? `, ${a.patient_age} y, ${esc(a.patient_gender)}` : '';
            const waiting = ['booked', 'checked_in'].includes(a.status);
            let actions = '';
            if (a.status === 'in_consultation') {
                actions += `<button type="button" class="btn-alt js-status-btn" data-url="${a.update_url}" data-status="completed">Done</button>`;
            }
            if (a.status === 'in_consultation' || waiting) {
                actions += `<button type="button" class="btn-alt js-status-btn" data-url="${a.update_url}" data-status="no_show">No-show</button>`;
            }
            let intake = '';
            if (a.complaint) {
                const row = (label, val, cls = '') => val ? `<div><dt class="text-label-sm ${cls}">${label}</dt><dd class="whitespace-pre-line ${cls}">${esc(val)}</dd></div>` : '';
                intake = `<details class="mt-1 text-body-md"><summary class="cursor-pointer text-light-primary hover:underline">Intake form</summary><dl class="mt-1 grid gap-1 min-w-[240px]">`
                    + row('Complaint', a.complaint) + row('Duration', a.symptom_duration) + row('History', a.medical_history)
                    + row('Allergies', a.allergies, 'text-crimson') + row('Current medicines', a.current_medications) + row('Phone', a.patient_phone)
                    + `</dl></details>`;
            }
            return `<tr>
                <td class="font-mono">${esc(a.code)}</td>
                <td><a href="${a.patient_url}" class="text-light-primary hover:underline font-medium">${esc(a.patient_name)}</a>${ageGender}${intake}</td>
                <td>${esc(a.label)}</td>
                <td>
                    <details class="text-body-md">
                        <summary class="cursor-pointer text-light-primary hover:underline">${a.diagnosis ? 'Edit Notes / Rx' : 'Add Notes / Rx'}</summary>
                        <form method="post" action="${a.notes_url}" class="mt-2 flex flex-col gap-2 min-w-[260px]">
                            <input type="hidden" name="_token" value="${csrf}">
                            <label class="text-label-sm">Consultation Notes<textarea class="field" name="consultation_notes" rows="2">${esc(a.consultation_notes)}</textarea></label>
                            <label class="text-label-sm">Diagnosis<input class="field" name="diagnosis" value="${esc(a.diagnosis)}"></label>
                            <label class="text-label-sm">Prescription (Resep)<textarea class="field" name="prescription" rows="2">${esc(a.prescription)}</textarea></label>
                            <button class="btn w-fit">Save Record</button>
                        </form>
                    </details>
                </td>
                <td class="flex flex-wrap gap-2">${actions}</td>
            </tr>`;
        }).join('');
    }

    async function refreshQueue() {
        try {
            const res = await fetch('{{ route('doctor.queue-data') }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            renderRows(data.appointments || []);
        } catch (_) {}
    }

    callNextBtn?.addEventListener('click', async () => {
        callNextBtn.disabled = true;
        try {
            const res = await fetch('{{ route('doctor.next') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });
            const data = await res.json();
            showAlert(data.message);
            await refreshQueue();
        } finally {
            callNextBtn.disabled = false;
        }
    });

    tbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-status-btn');
        if (!btn) return;
        btn.disabled = true;
        try {
            const res = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ status: btn.dataset.status })
            });
            const data = await res.json();
            showAlert(data.message);
            await refreshQueue();
        } finally {
            btn.disabled = false;
        }
    });

    setInterval(refreshQueue, 5000);
})();
</script>
@endsection
