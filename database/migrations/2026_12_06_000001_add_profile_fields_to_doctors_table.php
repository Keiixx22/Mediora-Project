<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->string('title', 50)->nullable()->after('prefix');
            $table->string('license_number', 100)->nullable()->after('title');
            $table->string('photo', 255)->nullable()->after('license_number');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn(['title', 'license_number', 'photo']);
        });
    }
};
