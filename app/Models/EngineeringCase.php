<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\CaseParameter;

class EngineeringCase extends Model
{
    protected $table = 'engineering_cases';

    protected $fillable = [
        'case_code',
        'crop',
        'variety',
        'case_date',
        'growth_stage',
        'location',
        'problem',
        'description',
        'action',
        'result',
        'status',
        'photo',
        'recommendation',
        'performance',
        'temperature',
        'humidity',
        'soil_moisture',
        'ph',
        'nitrogen',
        'phosphorus',
        'potassium',
    ];

    protected $casts = [
        'case_date' => 'date',
        'temperature' => 'decimal:2',
        'humidity' => 'decimal:2',
        'soil_moisture' => 'decimal:2',
        'ph' => 'decimal:2',
        'nitrogen' => 'decimal:2',
        'phosphorus' => 'decimal:2',
        'potassium' => 'decimal:2',
        'performance' => 'decimal:2',
    ];

    public function parameters(): HasMany
    {
        return $this->hasMany(
            CaseParameter::class,
            'engineering_case_id'
        );
    }

    /**
     * Evaluasi parameter sensor / kondisi awal case dengan fallback '-' jika data tidak ada.
     */
    public function getEvaluatedParametersAttribute(): array
    {
        $getVal = function ($col, $name) {
            if ($this->{$col} !== null && $this->{$col} !== '') {
                return (float)$this->{$col};
            }
            if ($this->relationLoaded('parameters') && $this->parameters) {
                $p = $this->parameters->firstWhere('parameter', $name);
                if ($p && $p->threshold_value !== null && $p->threshold_value !== '') {
                    return (float)$p->threshold_value;
                }
            }
            return null;
        };

        $valMoisture = $getVal('soil_moisture', 'Moisture');
        $valPh = $getVal('ph', 'pH Tanah');
        $valTemp = $getVal('temperature', 'Suhu Udara');
        $valN = $getVal('nitrogen', 'Nitrogen (N)');
        $valP = $getVal('phosphorus', 'Phosphorus (P)');
        $valK = $getVal('potassium', 'Potassium (K)');

        $evaluated = [
            [
                'name' => 'Moisture',
                'value' => $valMoisture !== null ? (rtrim(rtrim(number_format($valMoisture, 2), '0'), '.') . '%') : '-',
                'condition' => $valMoisture !== null ? (($valMoisture >= 50 && $valMoisture <= 80) ? 'Normal' : ($valMoisture < 50 ? 'Kering' : 'Basah')) : '-',
                'condition_type' => $valMoisture !== null ? (($valMoisture >= 50 && $valMoisture <= 80) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valMoisture !== null ? ($valMoisture >= 50 && $valMoisture <= 80) : null,
                'ideal' => '50 – 80%',
            ],
            [
                'name' => 'pH Tanah',
                'value' => $valPh !== null ? rtrim(rtrim(number_format($valPh, 2), '0'), '.') : '-',
                'condition' => $valPh !== null ? (($valPh >= 6.0 && $valPh <= 7.0) ? 'Normal' : ($valPh < 6.0 ? 'Masam' : 'Basa')) : '-',
                'condition_type' => $valPh !== null ? (($valPh >= 6.0 && $valPh <= 7.0) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valPh !== null ? ($valPh >= 6.0 && $valPh <= 7.0) : null,
                'ideal' => '6.0 – 7.0',
            ],
            [
                'name' => 'Suhu Udara',
                'value' => $valTemp !== null ? (rtrim(rtrim(number_format($valTemp, 2), '0'), '.') . '°C') : '-',
                'condition' => $valTemp !== null ? (($valTemp >= 20 && $valTemp <= 30) ? 'Normal' : ($valTemp < 20 ? 'Rendah' : 'Tinggi')) : '-',
                'condition_type' => $valTemp !== null ? (($valTemp >= 20 && $valTemp <= 30) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valTemp !== null ? ($valTemp >= 20 && $valTemp <= 30) : null,
                'ideal' => '20 – 30°C',
            ],
            [
                'name' => 'Nitrogen (N)',
                'value' => $valN !== null ? (rtrim(rtrim(number_format($valN, 2), '0'), '.') . ' mg/kg') : '-',
                'condition' => $valN !== null ? (($valN >= 30 && $valN <= 60) ? 'Normal' : ($valN < 30 ? 'Rendah' : 'Tinggi')) : '-',
                'condition_type' => $valN !== null ? (($valN >= 30 && $valN <= 60) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valN !== null ? ($valN >= 30 && $valN <= 60) : null,
                'ideal' => '30 – 60 mg/kg',
            ],
            [
                'name' => 'Phosphorus (P)',
                'value' => $valP !== null ? (rtrim(rtrim(number_format($valP, 2), '0'), '.') . ' mg/kg') : '-',
                'condition' => $valP !== null ? (($valP >= 15 && $valP <= 40) ? 'Normal' : ($valP < 15 ? 'Rendah' : 'Tinggi')) : '-',
                'condition_type' => $valP !== null ? (($valP >= 15 && $valP <= 40) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valP !== null ? ($valP >= 15 && $valP <= 40) : null,
                'ideal' => '15 – 40 mg/kg',
            ],
            [
                'name' => 'Potassium (K)',
                'value' => $valK !== null ? (rtrim(rtrim(number_format($valK, 2), '0'), '.') . ' mg/kg') : '-',
                'condition' => $valK !== null ? (($valK >= 50 && $valK <= 80) ? 'Normal' : ($valK < 50 ? 'Rendah' : 'Tinggi')) : '-',
                'condition_type' => $valK !== null ? (($valK >= 50 && $valK <= 80) ? 'success' : 'danger') : 'neutral',
                'is_normal' => $valK !== null ? ($valK >= 50 && $valK <= 80) : null,
                'ideal' => '50 – 80 mg/kg',
            ],
        ];

        $coreNames = ['Moisture', 'pH Tanah', 'Suhu Udara', 'Nitrogen (N)', 'Phosphorus (P)', 'Potassium (K)'];
        if ($this->relationLoaded('parameters') && $this->parameters) {
            foreach ($this->parameters as $param) {
                if (!in_array($param->parameter, $coreNames, true)) {
                    $numVal = rtrim(rtrim(number_format((float) $param->threshold_value, 2), '0'), '.');
                    $evaluated[] = [
                        'name' => $param->parameter,
                        'value' => $numVal . ($param->unit ? ' ' . $param->unit : ''),
                        'condition' => $param->condition ?: trim($param->operator . ' ' . $numVal),
                        'condition_type' => 'neutral',
                        'is_normal' => null,
                        'ideal' => '-',
                    ];
                }
            }
        }

        return $evaluated;
    }
}