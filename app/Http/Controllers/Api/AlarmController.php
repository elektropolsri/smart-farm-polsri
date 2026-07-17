<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AlarmLog;
use App\Models\AlarmRule;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AlarmController extends Controller
{
    /**
     * GET /api/alarm-rules
     * Returns alarm rules with their associated devices.
     */
    public function rules(): JsonResponse
    {
        $rules = AlarmRule::with(['device' => function ($q) {
            $q->withTrashed()->select('id', 'name', 'unit', 'display_decimals');
        }])->where('is_enabled', true)->get();

        return response()->json(['success' => true, 'data' => $rules]);
    }

    /**
     * GET /api/alarm-logs
     * Returns filtered alarm logs and resolves their dynamic colors.
     */
    public function logs(Request $request): JsonResponse
    {
        $query = AlarmLog::with(['device' => function ($q) {
            $q->withTrashed()->select('id', 'name', 'unit', 'display_decimals');
        }])->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        
        if ($request->filled('device_id')) {
            $query->where('device_id', $request->device_id);
        }
        
        if ($request->filled('start_date')) {
            $query->where('created_at', '>=', \Carbon\Carbon::parse($request->start_date)->startOfDay());
        }

        if ($request->filled('end_date')) {
            $query->where('created_at', '<=', \Carbon\Carbon::parse($request->end_date)->endOfDay());
        }
        
        $paginator = $query->paginate($request->input('per_page', 20));

        // Resolve alarm colors from alarm_rules thresholds
        $deviceIds = collect($paginator->items())->pluck('device_id')->unique();
        $rules = AlarmRule::whereIn('device_id', $deviceIds)
            ->where('is_enabled', true)
            ->get()
            ->keyBy('device_id');

        $paginator->getCollection()->transform(function ($log) use ($rules) {
            $rule = $rules->get($log->device_id);
            $color = null;
            if ($rule && is_array($rule->thresholds)) {
                foreach ($rule->thresholds as $threshold) {
                    if (strtolower($threshold['label'] ?? '') === strtolower($log->alarm_level)) {
                        $color = $threshold['color'] ?? null;
                        break;
                    }
                }
            }
            // Fallback: safe state
            if (!$color && strtolower($log->alarm_level) === 'safe') {
                $color = '#22c55e';
            }
            $log->alarm_color = $color;
            return $log;
        });

        return response()->json($paginator);
    }

    /**
     * GET /api/alarm-rules-internal
     * Internal endpoint for mqtt_client to fetch alarm rules.
     */
    public function internalRules()
    {
        return AlarmRule::with(['device' => function ($q) {
            $q->select('id', 'name', 'unit', 'display_decimals');
        }])->where('is_enabled', true)->get();
    }

    /**
     * POST /api/alarm-logs
     * Internal endpoint for mqtt_client to store a new alarm log.
     */
    public function storeLog(Request $request)
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id',
            'alarm_level' => 'required|string|max:50',
            'value' => 'required|numeric',
            'message' => 'nullable|string|max:500',
        ]);

        return AlarmLog::create($request->only(['device_id', 'alarm_level', 'value', 'message']));
    }
}
