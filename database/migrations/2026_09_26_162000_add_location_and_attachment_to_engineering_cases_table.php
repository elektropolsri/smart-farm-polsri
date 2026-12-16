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
        if (Schema::hasTable('engineering_cases') && !Schema::hasColumn('engineering_cases', 'location')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->string('location', 100)->nullable()->after('growth_stage');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('engineering_cases') && Schema::hasColumn('engineering_cases', 'location')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }
    }
};
