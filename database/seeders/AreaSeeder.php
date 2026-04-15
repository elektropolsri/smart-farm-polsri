<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $terminals = DB::table('terminals')->pluck('id', 'name');

        DB::table('areas')->insert([
            // Terminal 1
            [
                'terminal_id' => $terminals['Terminal 1'],
                'name' => 'Basement T1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'terminal_id' => $terminals['Terminal 1'],
                'name' => 'Parking Area T1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Terminal 2
            [
                'terminal_id' => $terminals['Terminal 2'],
                'name' => 'Departure T2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Area Luar
            [
                'terminal_id' => $terminals['Area Luar'],
                'name' => 'Runway Area',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
