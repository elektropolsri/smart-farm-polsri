<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $areas = DB::table('areas')->pluck('id', 'name');

        DB::table('devices')->insert([
            [
                'area_id' => null,
                'name' => 'Level Sensor 1',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/level/1',
                'value_path' => 'val',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null,
                'name' => 'Level Sensor 2',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/level/2',
                'value_path' => 'val',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null, // Sensor Testing tanpa Area
                'name' => 'Rain Station 1',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/bucket/1',
                'value_path' => 'mm_per_menit',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null,
                'name' => 'Rain Station 1 Total',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/bucket/1',
                'value_path' => 'total_mm_hari_ini',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null,
                'name' => 'Rain Station 2',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/bucket/2',
                'value_path' => 'mm_per_menit',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null,
                'name' => 'Rain Station 2 Total',
                'is_active' => 1,
                'mqtt_topic' => 'T3/rain/bucket/2',
                'value_path' => 'total_mm_hari_ini',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
