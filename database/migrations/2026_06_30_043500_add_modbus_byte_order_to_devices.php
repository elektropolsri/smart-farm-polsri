<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add byte_order column to devices table for FLOAT32 endianness support,
     * and expand modbus_data_type to include UINT16.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('modbus_byte_order', 10)->nullable()->after('modbus_data_type')
                ->comment('Byte order for FLOAT32: ABCD, DCBA, CDAB, BADC');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('modbus_byte_order');
        });
    }
};
