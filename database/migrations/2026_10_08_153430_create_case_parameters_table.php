<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('case_parameters')) {
            Schema::create('case_parameters', function (Blueprint $table) {
                $table->id();

                $table->foreignId('engineering_case_id')
                    ->constrained('engineering_cases')
                    ->cascadeOnDelete();

                $table->string('parameter');
                $table->string('operator', 5);
                $table->decimal('threshold_value', 12, 4);
                $table->decimal('actual_value', 12, 4)->nullable();
                $table->string('unit')->nullable();
                $table->string('condition')->nullable();
                $table->timestamp('sensor_synced_at')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('case_parameters');
    }
};