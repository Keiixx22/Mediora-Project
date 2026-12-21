<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        if (! app()->isLocal()) {
            return;
        }

        // Recognize the original seeded local accounts without changing their passwords or roles.
        $accounts = [
            'admin@mediora.test' => 'admin',
            'staff@mediora.test' => 'staff',
            'patient@mediora.test' => 'patient',
            'arya@mediora.test' => 'doctor',
            'nadia@mediora.test' => 'doctor',
            'hendrik@mediora.test' => 'doctor',
            'clarissa@mediora.test' => 'doctor',
        ];

        foreach ($accounts as $email => $role) {
            $user = DB::table('users')->where('email', $email)->where('role', $role)->first();
            if ($user && password_verify('password', $user->password)) {
                DB::table('users')->where('id', $user->id)->update(['is_demo' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }
};
