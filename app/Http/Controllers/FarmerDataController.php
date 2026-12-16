<?php

namespace App\Http\Controllers;

use App\Models\FarmerData;
use Illuminate\Http\Request;

class FarmerDataController extends Controller
{
    public function index()
    {
        // Mengambil semua data petani
        // Data terbaru ditampilkan paling atas
        $farmerData = FarmerData::latest()->get();

        return view('Farmer.index', compact('farmerData'));
    }

    public function create()
    {
        return view('Farmer.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([

            'tanggal_pengisian' => 'required|date',

            'jenis_tanaman' => 'required|string|max:255',

            'varietas' => 'nullable|string|max:255',

            'luas_lahan' => 'required|numeric|min:0',

            'umur_tanaman' => 'required|integer|min:0',

            'jumlah_pohon' => 'required|integer|min:0',

            'lokasi_lahan' => 'required|string|max:255',

            'jenis_aktivitas' => 'required|string|max:255',

            'catatan_aktivitas' => 'nullable|string',
        ]);

        // Simpan ke database
        FarmerData::create($validated);

        // Kembali ke halaman Data Petani
        return redirect()
            ->route('farmer.index')
            ->with('success', 'Data petani berhasil disimpan.');
    }
}