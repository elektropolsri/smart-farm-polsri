<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('device_readings', function (Blueprint $table) {
            // Remove ThermIQ-specific columns
            $table->dropForeign(['area_id']);
            $table->dropColumn(['area_id', 'temperature', 'humidity', 'battery']);

            // Add generic value column
            $table->decimal('value', 10, 2)->nullable()->after('device_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('device_readings', function (Blueprint $table) {
            $table->dropColumn('value');

            // Restore ThermIQ columns
            $table->foreignId('area_id')->after('id')->constrained('areas')->onDelete('cascade');
            $table->decimal('temperature', 5, 2)->nullable()->after('device_id');
            $table->decimal('humidity', 5, 2)->nullable()->after('temperature');
            $table->integer('battery')->nullable()->after('humidity');
        });
    }
};
