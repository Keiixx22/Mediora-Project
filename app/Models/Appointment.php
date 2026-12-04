<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public const WAITING = ['booked', 'checked_in'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date', 'walk_in' => 'boolean', 'alerted_at' => 'datetime', 'next_alerted_at' => 'datetime'];
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function code(): string
    {
        return sprintf('%s-%03d', $this->doctor->prefix, $this->number);
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    public function cancellable(): bool
    {
        $cutoff = $this->date->copy()->setTimeFromTimeString($this->doctor->shift_start)
            ->subHours(config('mediora.cancel_cutoff_hours'));

        return $this->status === 'booked' && now()->lt($cutoff);
    }

    /** People in front of this patient, including the one in consultation. */
    public function patientsAhead(): int
    {
        return self::where('doctor_id', $this->doctor_id)->whereDate('date', $this->date)
            ->where(fn ($q) => $q->where('status', 'in_consultation')
                ->orWhere(fn ($w) => $w->whereIn('status', self::WAITING)->where('number', '<', $this->number)))
            ->count();
    }
}
