<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Doctor extends Model
{
    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    protected $fillable = ['department_id', 'prefix', 'title', 'license_number', 'photo', 'fee', 'work_days', 'shift_start', 'shift_end', 'minutes_per_patient'];

    protected function casts(): array
    {
        return ['work_days' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function leaves()
    {
        return $this->hasMany(DoctorLeave::class);
    }

    public function capacity(): int
    {
        $minutes = (strtotime($this->shift_end) - strtotime($this->shift_start)) / 60;

        return (int) floor($minutes / $this->minutes_per_patient);
    }

    public function dayNames(): string
    {
        return collect($this->work_days)->map(fn ($d) => self::DAYS[(int) $d])->join(' / ');
    }

    public function fullName(): string
    {
        $name = $this->user?->name ?? '';

        return $this->title ? "{$name}, {$this->title}" : $name;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->user?->name ?? 'DR'))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');
    }

    public function worksOn(Carbon $date): bool
    {
        return in_array($date->dayOfWeekIso, array_map('intval', $this->work_days), true)
            && ! $this->leaves()->whereDate('date', $date)->exists();
    }

    public function isFull(Carbon $date): bool
    {
        return $this->appointments()->whereDate('date', $date)->where('status', '!=', 'cancelled')->count() >= $this->capacity();
    }

    /** First working day within 60 days that still has room. */
    public function nextAvailableDate(): ?Carbon
    {
        for ($i = 0; $i < 60; $i++) {
            $date = today()->addDays($i);

            if ($i === 0 && now()->format('H:i') >= $this->shift_end) {
                continue;
            }

            if ($this->worksOn($date) && ! $this->isFull($date)) {
                return $date;
            }
        }

        return null;
    }
}
