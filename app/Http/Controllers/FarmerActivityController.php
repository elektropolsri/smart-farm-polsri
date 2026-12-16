<?php

namespace App\Http\Controllers;

use App\Models\FarmerActivity;
use Illuminate\Http\Request;

class FarmerActivityController extends Controller
{
    public function create()
    {
        return view('Farmer.activity');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal_aktivitas' => 'required|date',

            'jenis_aktivitas' => 'required|array|min:1',

            'durasi_pekerjaan' => 'required|numeric|min:0',

            'jumlah_pekerja' => 'required|integer|min:1',

            'alat' => 'nullable|string|max:255',

            'pupuk' => 'nullable|string|max:255',

            'jumlah_pupuk' => 'nullable|numeric|min:0',

            'aktivitas_lainnya' => 'nullable|string',

            'catatan' => 'nullable|string',

            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request
                ->file('foto')
                ->store('aktivitas-petani', 'public');
        }

        FarmerActivity::create($validated);

        return redirect()
            ->route('farmer.activity.create')
            ->with('success', 'Aktivitas petani berhasil disimpan.');
    }
}