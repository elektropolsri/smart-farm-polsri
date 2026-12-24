<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;

class FertilizerReadingQuery
{
    // Validasi parameter filter
    public static function filters(Request $request): array
    {
        $data = $request->validate([
            'period' => 'nullable|in:all,day,range',

            'date' => 'exclude_unless:period,day|required|date_format:Y-m-d',

            'date_from' => 'exclude_unless:period,range|required|date_format:Y-m-d',

            'date_to' => 'exclude_unless:period,range|required|date_format:Y-m-d|after_or_equal:date_from',

            'sensor' => 'nullable|in:all,Sensor Soil,Sensor Soil 1,Sensor Soil 2,Sensor Soil 3',

            'source' => 'nullable|in:all,historical,live',
        ]);

        return [
            'period' => $data['period'] ?? 'all',
            'date' => $data['date'] ?? null,
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'sensor' => $data['sensor'] ?? 'all',
            'source' => $data['source'] ?? 'all',
        ];
    }

    // Query data historis dan MQTT
    public static function query(
        string $tanaman,
        array $filters = []
    ): Builder {
        $query = DB::table('fertilizer_readings as fr')
            ->leftJoin(
                'fertilizer_measurements as fm',
                'fr.measurement_id',
                '=',
                'fm.id'
            )
            ->select(
                'fr.*',
                'fm.measured_crop',
                'fm.received_at as measurement_received_at'
            )
            ->selectRaw(
                "COALESCE(fm.source, 'historical') as measurement_source"
            )
            ->where('fr.tanaman', $tanaman)
            ->where(function ($query) {
                $query->whereNull('fr.measurement_id')
                    ->orWhere('fm.source', 'live');
            });

        // Filter perangkat sensor
        if (($filters['sensor'] ?? 'all') !== 'all') {
            $query->where(
                'fr.sensor_code',
                $filters['sensor']
            );
        }

        // Filter sumber data
        if (($filters['source'] ?? 'all') === 'historical') {
            $query->whereNull('fr.measurement_id');
        }

        if (($filters['source'] ?? 'all') === 'live') {
            $query->where('fm.source', 'live');
        }

        // Filter periode pengukuran
        $period = $filters['period'] ?? 'all';

        if ($period === 'day' || $period === 'range') {
            $startDate = $period === 'day'
                ? $filters['date']
                : $filters['date_from'];

            $endDate = $period === 'day'
                ? $filters['date']
                : $filters['date_to'];

            $start = CarbonImmutable::parse(
                $startDate,
                'Asia/Jakarta'
            )->startOfDay();

            $end = CarbonImmutable::parse(
                $endDate,
                'Asia/Jakarta'
            )->addDay()->startOfDay();

            $query->where(
                'fr.created_at',
                '>=',
                $start->format('Y-m-d H:i:s')
            )->where(
                'fr.created_at',
                '<',
                $end->format('Y-m-d H:i:s')
            );
        }

        return $query;
    }
}