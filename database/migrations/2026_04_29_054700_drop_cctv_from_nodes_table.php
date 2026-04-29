<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop all CCTV-related columns from nodes table and the node_captures table.
     */
    public function up(): void
    {
        // Drop the captures table first (FK dependency)
        Schema::dropIfExists('node_captures');

        // Drop CCTV columns from nodes
        Schema::table('nodes', function (Blueprint $table) {
            $columns = [
                'cctv_enabled',
                'cctv_source_type',
                'cctv_capture_url',
                'cctv_auth_type',
                'cctv_username',
                'cctv_password_or_token',
                'cctv_timeout_seconds',
                'cctv_notes',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('nodes', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->boolean('cctv_enabled')->default(false)->after('is_active');
            $table->string('cctv_source_type')->nullable()->after('cctv_enabled');
            $table->text('cctv_capture_url')->nullable()->after('cctv_source_type');
            $table->string('cctv_auth_type')->nullable()->after('cctv_capture_url');
            $table->string('cctv_username')->nullable()->after('cctv_auth_type');
            $table->text('cctv_password_or_token')->nullable()->after('cctv_username');
            $table->unsignedInteger('cctv_timeout_seconds')->default(10)->after('cctv_password_or_token');
            $table->text('cctv_notes')->nullable()->after('cctv_timeout_seconds');
        });

        Schema::create('node_captures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_id')->constrained()->cascadeOnDelete();
            $table->string('source_type');
            $table->string('status');
            $table->string('image_path')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['node_id', 'captured_at']);
        });
    }
};
