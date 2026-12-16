<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('farmer_activities')) {
            Schema::create('farmer_activities', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal_aktivitas');
                $table->json('jenis_aktivitas');
                $table->decimal('durasi_pekerjaan', 8, 2);
                $table->integer('jumlah_pekerja');
                $table->string('alat')->nullable();
                $table->string('pupuk')->nullable();
                $table->decimal('jumlah_pupuk', 10, 2)->nullable();
                $table->string('aktivitas_lainnya')->nullable();
                $table->text('catatan')->nullable();
                $table->string('foto')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('farmer_activities');
    }
};
