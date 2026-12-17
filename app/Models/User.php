<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // "role" is deliberately not fillable: registration always creates a patient.
    protected $fillable = [
        'name',
        'birth_date',
        'gender',
        'address',
        'phone',
        'email',
        'avatar',
        'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'password' => 'hashed',
        ];
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    /** Public URL of the profile picture, or null when none was uploaded. */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset($this->avatar) : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'admin', 'staff' => 'desk',
            'doctor' => 'doctor',
            default => 'queue',
        };
    }
}
