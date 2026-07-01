<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Modbus TCP protocol columns to nodes and devices tables.
     * This migration supports the Multi-Protocol IoT Gateway architecture,
     * allowing nodes to use either MQTT or Modbus TCP as their data source.
     */
    public function up(): void
    {
        // ── Nodes Table: Connection-level Modbus parameters ──
        Schema::table('nodes', function (Blueprint $table) {
            // Protocol discriminator (default MQTT for backward-compat)
            $table->string('protocol_type', 20)->default('MQTT')->after('name');

            // Modbus TCP connection parameters (nullable — only used when protocol_type = MODBUS_TCP)
            $table->string('modbus_ip')->nullable()->after('protocol_type');
            $table->unsignedInteger('modbus_port')->nullable()->after('modbus_ip');
            $table->unsignedTinyInteger('modbus_unit_id')->nullable()->after('modbus_port');
            $table->unsignedInteger('modbus_polling_interval')->nullable()->after('modbus_unit_id')
                ->comment('Polling interval in milliseconds');

            // Make MQTT-specific fields nullable (they were required before)
            $table->string('mqtt_topic')->nullable()->change();
            $table->string('filter_key')->nullable()->change();
            $table->string('filter_value')->nullable()->change();
        });

        // ── Devices Table: Register-level Modbus parameters ──
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedInteger('modbus_register_address')->nullable()->after('value_path');
            $table->string('modbus_register_type', 30)->nullable()->after('modbus_register_address')
                ->comment('HOLDING_REGISTER or INPUT_REGISTER');
            $table->string('modbus_data_type', 20)->nullable()->after('modbus_register_type')
                ->comment('INT16, FLOAT32, etc.');
            $table->float('modbus_scale')->nullable()->after('modbus_data_type')
                ->comment('Multiplier to convert raw integer to actual value');

            // Make MQTT-specific field nullable
            $table->string('value_path')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn([
                'protocol_type',
                'modbus_ip',
                'modbus_port',
                'modbus_unit_id',
                'modbus_polling_interval',
            ]);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'modbus_register_address',
                'modbus_register_type',
                'modbus_data_type',
                'modbus_scale',
            ]);
        });
    }
};
