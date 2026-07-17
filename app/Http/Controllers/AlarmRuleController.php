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
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = AlarmRule::with(['device' => function ($q) {
                $q->withTrashed();
            }, 'device.node']);

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('rule_name', function($rule) {
                    $name = $rule->name ?? 'Untitled Rule';
                    return '<div class="flex flex-col">
                        <span class="text-sm font-bold text-slate-900 dark:text-white">' . $name . '</span>
                        <span class="text-[10px] text-slate-400 font-semibold italic">Cooldown: ' . $rule->cooldown_seconds . 's</span>
                    </div>';
                })
                ->addColumn('sensor_source', function($rule) {
                    $deviceName = $rule->device->name ?? '—';
                    $nodeName = $rule->device && $rule->device->node ? $rule->device->node->name : 'Standalone';
                    return '<div class="flex flex-col">
                        <span class="text-sm text-slate-900 dark:text-white font-medium">' . $deviceName . '</span>
                        <span class="text-[10px] text-slate-400 uppercase tracking-tighter">' . $nodeName . '</span>
                    </div>';
                })
                ->addColumn('threshold_levels', function($rule) {
                    $html = '<div class="flex flex-wrap gap-1.5">';
                    if(is_array($rule->thresholds)) {
                        foreach ($rule->thresholds as $threshold) {
                            $html .= '<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-tight border shadow-sm"
                                    style="color: ' . $threshold['color'] . '; background-color: ' . $threshold['color'] . '15; border-color: ' . $threshold['color'] . '30;">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: ' . $threshold['color'] . ';"></span>
                                ' . $threshold['label'] . ' (' . $threshold['operator'] . ' ' . $threshold['value'] . ')
                            </div>';
                        }
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status', function($rule) {
                    $class = $rule->is_enabled 
                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' 
                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
                    $text = $rule->is_enabled ? '✅ Enabled' : '⏸️ Paused';
                    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ' . $class . '">' . $text . '</span>';
                })
                ->addColumn('action', function($rule) {
                    $editUrl = route('alarm-rules.edit', $rule->id);
                    $html = '<div class="flex items-center justify-center space-x-2">';
                    if (auth()->user() && auth()->user()->can('manage-alarm-rules')) {
                        $html .= '<a href="'.$editUrl.'" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Rule">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        </a>
                        <button @click="deleteModal = true; ruleId = '.$rule->id.'" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Rule">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['rule_name', 'sensor_source', 'threshold_levels', 'status', 'action'])
                ->make(true);
        }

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
