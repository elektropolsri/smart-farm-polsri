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
        if (!Schema::hasTable('case_parameters')) {
            Schema::create('case_parameters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('engineering_case_id')
                    ->constrained('engineering_cases')
                    ->cascadeOnDelete();
                $table->foreignId('device_id')
                    ->nullable()
                    ->constrained('devices')
                    ->nullOnDelete();
                $table->string('device_name', 150)->nullable();
                $table->string('parameter');
                $table->string('operator', 5);
                $table->decimal('threshold_value', 12, 4);
                $table->decimal('actual_value', 12, 4)->nullable();
                $table->string('unit', 50)->nullable();
                $table->string('condition')->nullable();
                $table->timestamp('sensor_synced_at')->nullable();
                $table->timestamps();
            });

            return;
        }

        // Kompatibel dengan tabel case_parameters yang sudah ada: hanya tambah kolom yang belum tersedia
        Schema::table('case_parameters', function (Blueprint $table) {
            if (!Schema::hasColumn('case_parameters', 'device_id')) {
                $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            }
            if (!Schema::hasColumn('case_parameters', 'device_name')) {
                $table->string('device_name', 150)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('case_parameters')) {
            Schema::table('case_parameters', function (Blueprint $table) {
                if (Schema::hasColumn('case_parameters', 'device_id')) {
                    $table->dropForeign(['device_id']);
                    $table->dropColumn('device_id');
                }
                if (Schema::hasColumn('case_parameters', 'device_name')) {
                    $table->dropColumn('device_name');
                }
            });
        }
    }
};
