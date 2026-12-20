
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fertilizer_readings', function (Blueprint $table) {
            $table->id();

            $table->string('sensor_code', 20);
            $table->string('tanaman', 20);

            // Nilai unsur tanah NPK
            $table->double('n_val');
            $table->double('p_val');
            $table->double('k_val');

            // Hasil Fuzzy Mamdani Nitrogen
            $table->double('skor_n');
            $table->string('kategori_n', 40);

            // Hasil Fuzzy Mamdani Fosfor
            $table->double('skor_p');
            $table->string('kategori_p', 40);

            // Hasil Fuzzy Mamdani Kalium
            $table->double('skor_k');
            $table->string('kategori_k', 40);

            // Rekomendasi pemupukan
            $table->text('rekomendasi_teks');

            // Waktu pencatatan sensor
            $table->timestamp('created_at')->nullable();

            // Index untuk pencarian dan grafik
            $table->index(['tanaman', 'sensor_code', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fertilizer_readings');
    }
};
