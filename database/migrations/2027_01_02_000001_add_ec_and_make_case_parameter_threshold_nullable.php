<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('engineering_cases') && !Schema::hasColumn('engineering_cases', 'ec')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->decimal('ec', 12, 4)->nullable()->after('ph');
            });
        }

        if (Schema::hasTable('case_parameters')) {
            Schema::table('case_parameters', function (Blueprint $table) {
                if (Schema::hasColumn('case_parameters', 'operator')) {
                    $table->string('operator', 5)->nullable()->change();
                }
                if (Schema::hasColumn('case_parameters', 'threshold_value')) {
                    $table->decimal('threshold_value', 12, 4)->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('case_parameters')) {
            Schema::table('case_parameters', function (Blueprint $table) {
                $table->string('operator', 5)->nullable(false)->change();
                $table->decimal('threshold_value', 12, 4)->nullable(false)->change();
            });
        }

        if (Schema::hasTable('engineering_cases') && Schema::hasColumn('engineering_cases', 'ec')) {
            Schema::table('engineering_cases', function (Blueprint $table) {
                $table->dropColumn('ec');
            });
        }
    }
};
