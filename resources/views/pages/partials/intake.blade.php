{{-- Patient intake form (filled in when booking). Expects $a; pass 'open' => true to show it expanded. --}}
@if ($a->complaint)
    <details class="mt-1 text-body-md" @if (!empty($open)) open @endif>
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
@else
    <span class="text-label-sm text-light-on-surface-variant">No intake form</span>
@endif
