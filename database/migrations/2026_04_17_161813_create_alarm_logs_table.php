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
        Schema::create('alarm_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->onDelete('cascade');
            $table->string('alarm_level')->comment('Label of the triggered alarm level');
            $table->decimal('value', 10, 2)->comment('Sensor value when alarm was triggered');
            $table->text('message')->nullable()->comment('Auto-generated descriptive message');
            $table->timestamp('acknowledged_at')->nullable()->comment('When admin acknowledged the alarm');
            $table->timestamps();

            $table->index(['device_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alarm_logs');
    }
};
