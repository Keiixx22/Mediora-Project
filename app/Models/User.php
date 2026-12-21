<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    // Role and demo status are managed by the application, never by profile or registration input.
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

    public function setEmailAttribute(string $email): void
    {
        $normalized = Str::lower(trim($email));
        if ($this->exists && $this->is_demo && Str::lower($this->getOriginal('email')) !== $normalized) {
            $this->attributes['is_demo'] = false;
        }
        $this->attributes['email'] = $normalized;
    }

    public function scopeWithEmail(Builder $query, string $email): Builder
    {
        return $query->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))]);
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'password' => 'hashed',
            'is_demo' => 'boolean',
        ];
    }

    public function canSkipLoginOtp(): bool
    {
        return app()->isLocal() && $this->is_demo
            && str_ends_with(Str::lower($this->email), '@mediora.test');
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
