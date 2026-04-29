<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('node_captures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_id')->constrained('nodes')->onDelete('cascade');
            $table->string('source_type')->nullable();
            $table->string('status', 20)->default('success');
            $table->string('image_path')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['node_id', 'captured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('node_captures');
    }
};
