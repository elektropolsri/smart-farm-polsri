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
        DB::table('areas')->insert([
            // Terminal 1
            [
                'name' => 'Basement T1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Parking Area T1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Terminal 2
            [
                'name' => 'Departure T2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Area Luar
            [
                'name' => 'Runway Area',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
