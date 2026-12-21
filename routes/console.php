<?php

use App\Models\User;
use App\Services\QueueService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('queue:shift-alerts', function (QueueService $queue) {
    $queue->sendOpenShiftAlerts();
})->purpose('Send queue alerts for consultations within open shifts');

Schedule::command('queue:shift-alerts')->everyMinute()->withoutOverlapping(5);

// php artisan user:role someone@example.com admin
Artisan::command('user:role {email} {role : patient|doctor|admin}', function (string $email, string $role) {
    if (! in_array($role, ['patient', 'doctor', 'staff', 'admin'], true)) {
        $this->error('Role must be patient, doctor, staff or admin.');
        return 1;
    }

    $user = User::where('email', strtolower($email))->first();
    if (! $user) {
        $this->error("No user with email {$email}.");
        return 1;
    }

    $user->role = $role;   // role is not mass-assignable on purpose
    $user->save();
    $this->info("{$user->email} is now {$role}.");
    return 0;
})->purpose('Change the role of a user');
