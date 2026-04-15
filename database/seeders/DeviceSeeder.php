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

        // Seed Nodes
        $nodeL1Id = DB::table('nodes')->insertGetId([
            'area_id' => null,
            'name' => 'Level Gateway 1',
            'mqtt_topic' => 'T3/rain/level/1',
            'filter_key' => null,
            'filter_value' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nodeL2Id = DB::table('nodes')->insertGetId([
            'area_id' => null,
            'name' => 'Level Gateway 2',
            'mqtt_topic' => 'T3/rain/level/2',
            'filter_key' => null,
            'filter_value' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nodeRain1Id = DB::table('nodes')->insertGetId([
            'area_id' => null,
            'name' => 'Rain Station Node 1',
            'mqtt_topic' => 'T3/rain/bucket/1',
            'filter_key' => 'name',
            'filter_value' => 'rain_station_1',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nodeRain2Id = DB::table('nodes')->insertGetId([
            'area_id' => null,
            'name' => 'Rain Station Node 2',
            'mqtt_topic' => 'T3/rain/bucket/2',
            'filter_key' => 'name',
            'filter_value' => 'rain_station_2',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed Devices (Sensors)
        DB::table('devices')->insert([
            // Level 1 Sensors
            [
                'node_id' => $nodeL1Id,
                'name' => 'Level Sensor 1',
                'value_path' => 'val',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Level 2 Sensors
            [
                'node_id' => $nodeL2Id,
                'name' => 'Level Sensor 2',
                'value_path' => 'val',
                'type' => 'level',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Rain Station 1 Sensors
            [
                'node_id' => $nodeRain1Id,
                'name' => 'Rain Station 1 Rate',
                'value_path' => 'mm_per_menit',
                'type' => 'rainfall',
                'unit' => 'mm/min',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'node_id' => $nodeRain1Id,
                'name' => 'Rain Station 1 Total',
                'value_path' => 'total_mm_hari_ini',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Rain Station 2 Sensors
            [
                'node_id' => $nodeRain2Id,
                'name' => 'Rain Station 2 Rate',
                'value_path' => 'mm_per_menit',
                'type' => 'rainfall',
                'unit' => 'mm/min',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'node_id' => $nodeRain2Id,
                'name' => 'Rain Station 2 Total',
                'value_path' => 'total_mm_hari_ini',
                'type' => 'rainfall',
                'unit' => 'mm',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
