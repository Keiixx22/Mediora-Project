<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Patient intake form, filled in when booking. Nullable so old rows and walk-ins stay valid.
        Schema::table('appointments', function (Blueprint $table) {
            $table->text('complaint')->nullable()->after('note');
            $table->string('symptom_duration', 50)->nullable()->after('complaint');
            $table->text('medical_history')->nullable()->after('symptom_duration');
            $table->string('allergies', 255)->nullable()->after('medical_history');
            $table->text('current_medications')->nullable()->after('allergies');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['complaint', 'symptom_duration', 'medical_history', 'allergies', 'current_medications']);
        });
    }
};
