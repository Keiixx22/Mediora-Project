<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->text('consultation_notes')->nullable()->after('status');
            $table->text('diagnosis')->nullable()->after('consultation_notes');
            $table->text('prescription')->nullable()->after('diagnosis');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['consultation_notes', 'diagnosis', 'prescription']);
        });
    }
};
