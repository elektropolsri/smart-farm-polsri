<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the old parameter-level CCTV schema so Sensor Device becomes the
     * single source of truth for camera configuration and capture history.
     */
    public function up(): void
    {
        if (Schema::hasTable('device_captures')) {
            Schema::drop('device_captures');
        }

        if (! Schema::hasTable('devices')) {
            return;
        }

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

        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column) => Schema::hasColumn('devices', $column)
        ));

        if ($existingColumns !== []) {
            Schema::table('devices', function (Blueprint $table) use ($existingColumns) {
                $table->dropColumn($existingColumns);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('devices')) {
            Schema::table('devices', function (Blueprint $table) {
                if (! Schema::hasColumn('devices', 'cctv_enabled')) {
                    $table->boolean('cctv_enabled')->default(false)->after('unit');
                }
                if (! Schema::hasColumn('devices', 'cctv_source_type')) {
                    $table->string('cctv_source_type')->nullable()->after('cctv_enabled');
                }
                if (! Schema::hasColumn('devices', 'cctv_capture_url')) {
                    $table->text('cctv_capture_url')->nullable()->after('cctv_source_type');
                }
                if (! Schema::hasColumn('devices', 'cctv_auth_type')) {
                    $table->string('cctv_auth_type')->nullable()->after('cctv_capture_url');
                }
                if (! Schema::hasColumn('devices', 'cctv_username')) {
                    $table->string('cctv_username')->nullable()->after('cctv_auth_type');
                }
                if (! Schema::hasColumn('devices', 'cctv_password_or_token')) {
                    $table->text('cctv_password_or_token')->nullable()->after('cctv_username');
                }
                if (! Schema::hasColumn('devices', 'cctv_timeout_seconds')) {
                    $table->unsignedInteger('cctv_timeout_seconds')->default(10)->after('cctv_password_or_token');
                }
                if (! Schema::hasColumn('devices', 'cctv_notes')) {
                    $table->text('cctv_notes')->nullable()->after('cctv_timeout_seconds');
                }
            });
        }

        if (! Schema::hasTable('device_captures')) {
            Schema::create('device_captures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('device_id')->constrained()->cascadeOnDelete();
                $table->string('source_type')->nullable();
                $table->string('image_path')->nullable();
                $table->timestamp('captured_at')->nullable();
                $table->string('status')->default('failed');
                $table->text('error_message')->nullable();
                $table->boolean('created_by_system')->default(true);
                $table->timestamps();
            });
        }
    }
};
