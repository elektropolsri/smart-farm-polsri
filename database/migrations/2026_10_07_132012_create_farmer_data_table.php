<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('farmer_data')) {
            Schema::create('farmer_data', function (Blueprint $table) {

                $table->id();

                $table->date('tanggal_pengisian');

                $table->string('jenis_tanaman');

                $table->string('varietas')->nullable();

                $table->decimal('luas_lahan', 10, 2);

                $table->integer('umur_tanaman');

                $table->integer('jumlah_pohon');

                $table->string('lokasi_lahan');

                $table->string('jenis_aktivitas');

                $table->text('catatan_aktivitas')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('farmer_data');
    }
};