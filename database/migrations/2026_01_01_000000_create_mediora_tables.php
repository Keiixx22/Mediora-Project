<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 30)->nullable();
            $t->date('dob')->nullable();
            $t->string('gender', 10)->nullable();
            $t->string('role', 10)->default('patient');
            $t->string('password');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('doctors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('department_id')->constrained()->restrictOnDelete();
            $t->string('prefix', 3);
            $t->unsignedInteger('fee');
            $t->json('work_days');
            $t->string('shift_start', 5);
            $t->string('shift_end', 5);
            $t->unsignedSmallInteger('minutes_per_patient')->default(60);
            $t->timestamps();
        });

        Schema::create('doctor_leaves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unique(['doctor_id', 'date']);
        });

        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $t->date('date');
            $t->unsignedSmallInteger('number');
            $t->string('status', 20)->default('booked');
            $t->string('payment_status', 10)->default('pending');
            $t->unsignedInteger('fee');
            $t->boolean('walk_in')->default(false);
            $t->string('note')->nullable();
            $t->timestamp('alerted_at')->nullable();
            $t->timestamp('next_alerted_at')->nullable();
            $t->timestamps();
            $t->unique(['doctor_id', 'date', 'number']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->timestamps();
        });

        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });

        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'jobs', 'audit_logs', 'appointments', 'doctor_leaves', 'doctors', 'departments', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
