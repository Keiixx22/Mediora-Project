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

    public function homeRoute(): string
    {
        return match ($this->role) {
            'admin', 'staff' => 'desk',
            'doctor' => 'doctor',
            default => 'queue',
        };
    }
}
