<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('engineering_cases') && !Schema::hasColumn('engineering_cases', 'description')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('engineering_cases') && Schema::hasColumn('engineering_cases', 'description')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};