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
        // 1. Drop foreign key constraint on areas (if exists, checking to be safe)
        if (Schema::hasColumn('areas', 'terminal_id')) {
            Schema::table('areas', function (Blueprint $table) {
                // Drop foreign key if it's named 'areas_terminal_id_foreign'
                $table->dropForeign(['terminal_id']);
                $table->dropColumn('terminal_id');
            });
        }

        // 2. Drop terminals table
        Schema::dropIfExists('terminals');

        // 3. Make area_id nullable on devices
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('area_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // To be safe in down we recreate the terminal table roughly
        Schema::create('terminals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->foreignId('terminal_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('area_id')->nullable(false)->change();
        });
    }
};
