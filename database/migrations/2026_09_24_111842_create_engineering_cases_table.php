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

                // Identitas case
                $table->string('case_code')->unique();

                // Konteks pertanian
                $table->string('crop')->nullable();
                $table->string('growth_stage')->nullable();
                $table->string('status')->default('Berhasil');
                $table->date('case_date')->nullable();

                // Kondisi lingkungan
                $table->decimal('temperature', 8, 2)->nullable();
                $table->decimal('humidity', 8, 2)->nullable();
                $table->decimal('soil_moisture', 8, 2)->nullable();
                $table->decimal('ph', 8, 2)->nullable();

                // Kondisi nutrisi
                $table->decimal('nitrogen', 10, 2)->nullable();
                $table->decimal('phosphorus', 10, 2)->nullable();
                $table->decimal('potassium', 10, 2)->nullable();

                // Pengalaman keputusan
                $table->text('problem')->nullable();
                $table->text('recommendation')->nullable();
                $table->text('action')->nullable();
                $table->text('result')->nullable();

                // Evaluasi awal case
                $table->decimal('performance', 5, 2)->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('engineering_cases');
    }
};