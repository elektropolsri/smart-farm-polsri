<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn([
                'cctv_enabled',
                'cctv_source_type',
                'cctv_capture_url',
                'cctv_auth_type',
                'cctv_username',
                'cctv_password_or_token',
                'cctv_timeout_seconds',
                'cctv_notes',
            ]);
        });
    }
};
