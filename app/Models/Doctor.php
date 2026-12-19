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
        return $this->hasMany(Appointment::class)->chaperone('doctor');
    }

    public function leaves()
    {
        return $this->hasMany(DoctorLeave::class);
    }

    public function queueCode(int $number): string
    {
        return sprintf('%s-%03d', $this->prefix, $number);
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
        return $this->user?->initials() ?? 'D';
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
        $today = today();
        $start = now()->format('H:i') >= $this->shift_end ? 1 : 0;
        $from = $today->copy()->addDays($start)->toDateString();
        $until = $today->copy()->addDays(60)->toDateString();
        $days = array_map('intval', $this->work_days);
        $capacity = $this->capacity();

        // Fetch the whole window once, including SQLite dates stored with a time.
        $leave = $this->leaves()->where('date', '>=', $from)->where('date', '<', $until)
            ->pluck('date')->mapWithKeys(fn ($day) => [$day->toDateString() => true]);
        $bookings = $this->appointments()->where('date', '>=', $from)->where('date', '<', $until)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('DATE(date) as visit_day, COUNT(*) as booked')
            ->groupBy('visit_day')->pluck('booked', 'visit_day');

        for ($i = $start; $i < 60; $i++) {
            $date = $today->copy()->addDays($i);
            $day = $date->toDateString();
            if (in_array($date->dayOfWeekIso, $days, true) && ! $leave->has($day)
                && $bookings->get($day, 0) < $capacity) {
                return $date;
            }
        }

        return null;
    }
}
