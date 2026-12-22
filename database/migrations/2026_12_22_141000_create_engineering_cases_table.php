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
        if (!Schema::hasTable('engineering_cases')) {
            Schema::create('engineering_cases', function (Blueprint $table) {
                $table->id();
                $table->string('case_code', 50)->unique();
                $table->foreignId('node_id')->nullable()->constrained('nodes')->nullOnDelete();
                $table->string('sensor_source_name', 150)->nullable();
                $table->timestamp('sensor_synced_at')->nullable();

                $table->string('crop', 100);
                $table->string('variety', 100)->nullable();
                $table->string('growth_stage', 100);
                $table->string('location', 150)->nullable();
                $table->date('case_date');
                $table->string('status', 50)->default('Selesai');

                // Snapshot pembacaan sensor IoT saat case dibuat
                $table->decimal('temperature', 8, 2)->nullable();
                $table->decimal('humidity', 8, 2)->nullable();
                $table->decimal('soil_moisture', 8, 2)->nullable();
                $table->decimal('ph', 8, 2)->nullable();
                $table->decimal('nitrogen', 10, 2)->nullable();
                $table->decimal('phosphorus', 10, 2)->nullable();
                $table->decimal('potassium', 10, 2)->nullable();
                $table->decimal('salinity', 10, 2)->nullable();

                $table->text('problem');
                $table->text('action')->nullable();
                $table->text('result')->nullable();
                $table->text('description')->nullable();
                $table->text('recommendation')->nullable();
                $table->text('feedback')->nullable();
                $table->decimal('performance', 5, 2)->nullable();
                $table->string('photo')->nullable();

                $table->timestamps();
            });

            return;
        }

        // Kompatibel dengan tabel engineering_cases yang sudah ada: hanya tambah kolom yang belum tersedia
        Schema::table('engineering_cases', function (Blueprint $table) {
            if (!Schema::hasColumn('engineering_cases', 'node_id')) {
                $table->foreignId('node_id')->nullable()->constrained('nodes')->nullOnDelete();
            }
            if (!Schema::hasColumn('engineering_cases', 'sensor_source_name')) {
                $table->string('sensor_source_name', 150)->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'sensor_synced_at')) {
                $table->timestamp('sensor_synced_at')->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'salinity')) {
                $table->decimal('salinity', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'feedback')) {
                $table->text('feedback')->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'variety')) {
                $table->string('variety', 100)->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'location')) {
                $table->string('location', 150)->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'photo')) {
                $table->string('photo')->nullable();
            }
            if (!Schema::hasColumn('engineering_cases', 'description')) {
                $table->text('description')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('engineering_cases')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                if (Schema::hasColumn('engineering_cases', 'node_id')) {
                    $table->dropForeign(['node_id']);
                    $table->dropColumn('node_id');
                }
                foreach (['sensor_source_name', 'sensor_synced_at', 'salinity', 'feedback'] as $col) {
                    if (Schema::hasColumn('engineering_cases', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
