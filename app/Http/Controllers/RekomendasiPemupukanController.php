<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;

class RekomendasiPemupukanController extends Controller
{
    public function index()
    {
        $file = resource_path('data/hasil_rekomendasi_pemupukan_kelapa.json');

        if (!File::exists($file)) {
            abort(404, 'File hasil prediksi belum ditemukan.');
        }

        $data = json_decode(File::get($file), true);

        if (!is_array($data)) {
            abort(500, 'Format data prediksi tidak valid.');
        }

        $distribusi = [
            'Tinggi' => 0,
            'Sedang' => 0,
            'Rendah' => 0,
        ];

        foreach ($data as &$row) {
            $kondisiN = strtolower(trim($row['Kondisi Nitrogen'] ?? ''));
            $kondisiP = strtolower(trim($row['Kondisi Fosfor'] ?? ''));
            $kondisiK = strtolower(trim($row['Kondisi Kalium'] ?? ''));

            $saranPupuk = [];

            if (in_array($kondisiN, ['sangat rendah', 'rendah'])) {
                $saranPupuk[] = 'Urea atau ZA (sumber Nitrogen)';
            }

            if (in_array($kondisiP, ['sangat rendah', 'rendah'])) {
                $saranPupuk[] = 'SP-36 atau superfosfat (sumber Fosfor)';
            }

            if (in_array($kondisiK, ['sangat rendah', 'rendah'])) {
                $saranPupuk[] = 'KCl atau MOP (sumber Kalium)';
            }

            $row['Saran Pupuk'] = empty($saranPupuk)
                ? 'Tidak ada kebutuhan pupuk khusus berdasarkan kondisi NPK yang terdeteksi. Lakukan pemantauan berkala.'
                : implode('; ', $saranPupuk);

            $status = $row['Prediksi Status Hara Tanah'] ?? '';

            if (isset($distribusi[$status])) {
                $distribusi[$status]++;
            }
        }

        unset($row);

        return view('rekomendasi-pemupukan.index', [
            'data' => $data,
            'jumlahData' => count($data),
            'distribusi' => $distribusi,
        ]);
    }
}