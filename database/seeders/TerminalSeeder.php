<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TerminalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('terminals')->insert([
            [
                'name' => 'Terminal 1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Terminal 2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Area Luar',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
