<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public const WAITING = ['booked', 'checked_in'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date', 'walk_in' => 'boolean', 'alerted_at' => 'datetime', 'next_alerted_at' => 'datetime', 'result_sent_at' => 'datetime',
            'checked_in_at' => 'datetime', 'called_at' => 'datetime'];
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    /** Has the doctor written anything down for this visit? */
    public function hasRecord(): bool
    {
        return filled($this->consultation_notes) || filled($this->diagnosis) || filled($this->prescription);
    }

    /** The result is shown to the patient (and emailed) only once the visit is done and a record exists. */
    public function resultReady(): bool
    {
        return $this->status === 'completed' && $this->hasRecord();
    }

    /** When the doctor's consultation hours start on the appointment date (app timezone, WIB). */
    public function startsAt(): \Carbon\CarbonInterface
    {
        return $this->date->copy()->setTimeFromTimeString($this->doctor->shift_start);
    }

    public function endsAt(): \Carbon\CarbonInterface
    {
        return $this->date->copy()->setTimeFromTimeString($this->doctor->shift_end);
    }

    /** Rough time this number will be called: shift start plus one slot per person before. */
    public function estimatedAt(): \Carbon\CarbonInterface
    {
        return $this->startsAt()->addMinutes(($this->number - 1) * $this->doctor->minutes_per_patient);
    }

    public function code(): string
    {
        return $this->doctor->queueCode($this->number);
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    public function cancellable(): bool
    {
        return $this->status === 'booked'
            && now()->lt($this->startsAt()->subHours(config('mediora.cancel_cutoff_hours')));
    }
}
