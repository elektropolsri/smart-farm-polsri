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
        Schema::table('nodes', function (Blueprint $table) {
            $table->string('mqtt_host')->nullable()->after('mqtt_topic');
            $table->string('mqtt_port')->nullable()->after('mqtt_host');
            $table->string('mqtt_username')->nullable()->after('mqtt_port');
            $table->string('mqtt_password')->nullable()->after('mqtt_username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn(['mqtt_host', 'mqtt_port', 'mqtt_username', 'mqtt_password']);
        });
    }
};
