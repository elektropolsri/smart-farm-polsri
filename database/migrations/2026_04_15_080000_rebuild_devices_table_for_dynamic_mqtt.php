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
        Schema::table('devices', function (Blueprint $table) {
            $table->string('mqtt_topic')->nullable()->after('is_active');
            $table->string('value_path')->nullable()->after('mqtt_topic');
            $table->string('type')->default('level')->after('value_path');
            $table->string('unit', 20)->default('mm')->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['mqtt_topic', 'value_path', 'type', 'unit']);
        });
    }
};
