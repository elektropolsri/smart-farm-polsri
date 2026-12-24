<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fertilizer_measurements', function (Blueprint $table) {
            $table->id();
            $table->uuid('sample_key')->unique();

            $table->foreignId('node_id')
                ->nullable()
                ->constrained('nodes')
                ->nullOnDelete();

            $table->string('sensor_code');
            $table->string('mqtt_topic');
            $table->string('source', 20);
            $table->string('measured_crop')->nullable();

            $table->decimal('n_val', 12, 4);
            $table->decimal('p_val', 12, 4);
            $table->decimal('k_val', 12, 4);

            $table->timestampTz('received_at');
            $table->timestampsTz();

            $table->index(['sensor_code', 'received_at']);
        });

        Schema::table('fertilizer_readings', function (Blueprint $table) {
            $table->foreignId('measurement_id')
                ->nullable()
                ->constrained('fertilizer_measurements')
                ->restrictOnDelete();

            $table->unique(['measurement_id', 'tanaman']);
        });
    }

    public function down(): void
    {
        Schema::table('fertilizer_readings', function (Blueprint $table) {
            $table->dropUnique(['measurement_id', 'tanaman']);
            $table->dropForeign(['measurement_id']);
            $table->dropColumn('measurement_id');
        });

        Schema::dropIfExists('fertilizer_measurements');
    }
};