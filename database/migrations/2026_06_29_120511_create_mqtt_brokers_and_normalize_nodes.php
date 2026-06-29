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
        // 1. Create the normalized mqtt_brokers table
        Schema::create('mqtt_brokers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('host');
            $table->unsignedInteger('port')->default(1883);
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Add foreign key to nodes table
        Schema::table('nodes', function (Blueprint $table) {
            $table->foreignId('mqtt_broker_id')->nullable()->after('area_id')->constrained('mqtt_brokers')->nullOnDelete();
        });

        // 3. Drop the denormalized flat columns from previous migration
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn(['mqtt_host', 'mqtt_port', 'mqtt_username', 'mqtt_password']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->string('mqtt_host')->nullable()->after('mqtt_topic');
            $table->string('mqtt_port')->nullable()->after('mqtt_host');
            $table->string('mqtt_username')->nullable()->after('mqtt_port');
            $table->string('mqtt_password')->nullable()->after('mqtt_username');
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->dropForeign(['mqtt_broker_id']);
            $table->dropColumn('mqtt_broker_id');
        });

        Schema::dropIfExists('mqtt_brokers');
    }
};
