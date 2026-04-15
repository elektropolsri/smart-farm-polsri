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
            $table->dropUnique(['area_id', 'name']);
            $table->dropForeign(['area_id']);
            $table->dropColumn(['area_id', 'mqtt_topic', 'is_active']);

            $table->foreignId('node_id')->after('id')->nullable()->constrained('nodes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['node_id']);
            $table->dropColumn('node_id');

            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('mqtt_topic')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }
};
