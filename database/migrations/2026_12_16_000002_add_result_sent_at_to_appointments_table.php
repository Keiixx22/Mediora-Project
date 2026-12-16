<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set when the consultation result PDF has been emailed to the patient.
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('result_sent_at')->nullable()->after('prescription');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('result_sent_at');
        });
    }
};
