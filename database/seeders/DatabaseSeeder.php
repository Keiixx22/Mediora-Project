<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo data for a class project. All accounts use the password "password". */
    public function run(): void
    {
        if (app()->isProduction() || User::exists()) {
            return;
        }

        $this->user('Admin MEDIORA', 'admin@mediora.test', 'admin');
        $this->user('Staff Reception', 'staff@mediora.test', 'staff');
        $this->user('Pasien Demo', 'patient@mediora.test', 'patient');

        $doctors = [
            ['Dr. Nadia Kusuma, Sp.JP', 'nadia', 'Cardiology', 'N', 250000, [1, 3, 5], '09:00', '14:00'],
            ['Dr. Hendrik Wijaya, Sp.A', 'hendrik', 'Pediatrics', 'H', 185000, [2, 4, 6], '08:30', '13:00'],
            ['Dr. Clarissa Tan, Sp.KK', 'clarissa', 'Dermatology', 'C', 220000, [1, 4, 5], '10:00', '16:00'],
            ['Dr. Arya Pratama', 'arya', 'General', 'A', 150000, [1, 2, 3, 4, 5], '08:00', '17:00'],
        ];

        foreach ($doctors as [$name, $login, $dept, $prefix, $fee, $days, $start, $end]) {
            $this->user($name, "$login@mediora.test", 'doctor')->doctor()->create([
                'department_id' => Department::firstOrCreate(['name' => $dept])->id,
                'prefix' => $prefix,
                'fee' => $fee,
                'work_days' => $days,
                'shift_start' => $start,
                'shift_end' => $end,
                'minutes_per_patient' => 30,
            ]);
        }
    }

    private function user(string $name, string $email, string $role): User
    {
        return User::forceCreate(['name' => $name, 'email' => $email, 'role' => $role, 'password' => bcrypt('password')]);
    }
}
