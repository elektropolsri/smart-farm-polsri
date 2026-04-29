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
        Schema::create('connection_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service');          // e.g. "mqtt_client", "websocket_server"
            $table->string('event');            // e.g. "connected", "disconnected", "error", "reconnecting", "offline", "shutdown"
            $table->text('message')->nullable();
            $table->json('metadata')->nullable(); // extra context (client_id, socket_id, error details, etc.)
            $table->timestamps();

            $table->index(['service', 'event']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('connection_logs');
    }
};
