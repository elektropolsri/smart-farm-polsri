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
                'area_id' => $areas['Basement T1'],
                'name' => 'Level Sensor A',
                'is_active' => 1,
                'mqtt_topic' => 'AP2/T1/Data',
                'value_path' => 'level_a',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => $areas['Parking Area T1'],
                'name' => 'Level Sensor B',
                'is_active' => 1,
                'mqtt_topic' => 'AP2/T1/Data',
                'value_path' => 'level_b',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => null, // Sensor Testing tanpa Area
                'name' => 'Rainfall Sensor A',
                'is_active' => 1,
                'mqtt_topic' => 'AP2/sensor/rainfall_a',
                'value_path' => null, // Raw value
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'area_id' => $areas['Runway Area'],
                'name' => 'Rainfall Sensor B',
                'is_active' => 1,
                'mqtt_topic' => 'AP2/sensor/rainfall_b',
                'value_path' => 'value', // JSON format { "value": 12.3 }
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
