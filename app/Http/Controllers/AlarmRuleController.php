<?php

namespace App\Http\Controllers;

use App\Models\AlarmRule;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AlarmRuleController extends Controller
{
    public function index()
    {
        $alarmRules = AlarmRule::with(['device' => function ($q) {
            $q->withTrashed();
        }, 'device.node'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Devices yang belum punya alarm rule (untuk dropdown di Create Modal)
        $availableDevices = Device::whereDoesntHave('alarmRule')
            ->with('node')
            ->orderBy('name')
            ->get();

        return view('pages.alarm-rules.index', compact('alarmRules', 'availableDevices'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id|unique:alarm_rules,device_id',
            'name' => 'nullable|string|max:100',
            'thresholds' => 'required|array|min:1',
            'thresholds.*.label' => 'required|string|max:50',
            'thresholds.*.operator' => 'required|in:<,<=,>,>=,==',
            'thresholds.*.value' => 'required|numeric',
            'thresholds.*.color' => 'required|string|max:7',
            'cooldown_seconds' => 'required|integer|min:0',
            'message_template' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Sort thresholds by value ascending for consistent evaluation
            $thresholds = collect($request->input('thresholds'))
                ->sortBy('value')
                ->values()
                ->toArray();

            AlarmRule::create([
                'device_id' => $request->input('device_id'),
                'name' => $request->input('name'),
                'thresholds' => $thresholds,
                'cooldown_seconds' => $request->input('cooldown_seconds', 0),
                'message_template' => $request->input('message_template'),
                'is_enabled' => true,
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->back()->with('success', 'Alarm rule created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create alarm rule: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to create alarm rule.'])
                ->withInput()
                ->with('show_create_modal', true);
        }
    }

    public function edit(string $id)
    {
        $alarmRule = AlarmRule::with(['device.node'])->findOrFail($id);

        return view('pages.alarm-rules.edit', compact('alarmRule'));
    }

    public function update(Request $request, string $id)
    {
        $alarmRule = AlarmRule::findOrFail($id);

        $request->validate([
            'name' => 'nullable|string|max:100',
            'thresholds' => 'required|array|min:1',
            'thresholds.*.label' => 'required|string|max:50',
            'thresholds.*.operator' => 'required|in:<,<=,>,>=,==',
            'thresholds.*.value' => 'required|numeric',
            'thresholds.*.color' => 'required|string|max:7',
            'cooldown_seconds' => 'required|integer|min:0',
            'message_template' => 'nullable|string|max:500',
            'is_enabled' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $thresholds = collect($request->input('thresholds'))
                ->sortBy('value')
                ->values()
                ->toArray();

            $alarmRule->update([
                'name' => $request->input('name'),
                'thresholds' => $thresholds,
                'cooldown_seconds' => $request->input('cooldown_seconds', 0),
                'message_template' => $request->input('message_template'),
                'is_enabled' => $request->boolean('is_enabled', true),
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->route('alarm-rules.index')->with('success', 'Alarm rule updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update alarm rule: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update alarm rule.'])
                ->withInput();
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $alarmRule = AlarmRule::findOrFail($id);
            $alarmRule->delete();

            DB::commit();
            $this->triggerReload();

            return redirect()->back()->with('success', 'Alarm rule deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete alarm rule: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to delete alarm rule.']);
        }
    }

    private function triggerReload()
    {
        try {
            $url = env('WEBSOCKET_INTERNAL_URL', 'http://websocket:3000') . '/api/trigger-reload';
            Http::timeout(2)->post($url);
        } catch (\Exception $e) {
            Log::warning('Failed to trigger hot reload: ' . $e->getMessage());
        }
    }
}
