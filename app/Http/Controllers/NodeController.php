<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\MqttBroker;
use App\Models\Node;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NodeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Node::with(['area', 'devices']);
            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('node_details', function($node) {
                    $areaName = $node->area ? $node->area->name : 'Standalone';
                    return '
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-slate-900 dark:text-white">' . $node->name . '</span>
                            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">' . $areaName . '</span>
                        </div>
                    ';
                })
                ->addColumn('protocol_config', function($node) {
                    $html = '<div class="flex flex-col gap-1">';
                    if($node->protocol_type === 'MODBUS_TCP') {
                        $html .= '<span class="inline-flex w-fit items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200">MODBUS TCP</span>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            <p>IP: <code class="font-mono text-indigo-600 dark:text-indigo-400 font-bold">' . $node->modbus_ip . ':' . $node->modbus_port . '</code></p>
                            <p>Unit ID: ' . $node->modbus_unit_id . ' | Interval: ' . $node->modbus_polling_interval . 'ms</p>
                        </div>';
                    } else {
                        $html .= '<span class="inline-flex w-fit items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200">MQTT</span>
                        <code class="text-[11px] text-primary-600 dark:text-primary-400 font-mono font-bold mt-1">' . $node->mqtt_topic . '</code>';
                        if($node->filter_key) {
                            $html .= '<div class="flex items-center gap-1.5 mt-1">
                                <span class="text-[10px] text-slate-400 italic">Filter:</span>
                                <code class="text-[10px] bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">' . $node->filter_key . '=' . $node->filter_value . '</code>
                            </div>';
                        }
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status', function($node) {
                    $color = $node->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200';
                    $dotColor = $node->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-red-500';
                    $text = $node->is_active ? 'Online' : 'Offline';

                    return '
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ' . $color . '">
                            <span class="w-1.5 h-1.5 rounded-full ' . $dotColor . '"></span>
                            ' . $text . '
                        </span>
                    ';
                })
                ->addColumn('action', function($node) {
                    $showUrl = route('nodes.show', $node->id);
                    $editUrl = route('nodes.edit', $node->id);
                    $html = '
                        <div class="flex items-center justify-center space-x-2">
                            <a href="'.$showUrl.'" class="p-2 text-slate-400 hover:text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 rounded-lg transition-all" title="View Sensor Device Detail">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12H9m12 0c-2.485 4-6 6-9 6s-6.515-2-9-6c2.485-4 6-6 9-6s6.515 2 9 6z" /></svg>
                            </a>';

                    if (auth()->user() && auth()->user()->can('manage-sensors')) {
                        $html .= '
                            <a href="'.$editUrl.'" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Sensor Device">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            </a>
                            <button @click="deleteModal = true; nodeId = '.$node->id.'" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Sensor Device">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>';
                    }

                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['node_details', 'protocol_config', 'status', 'action'])
                ->make(true);
        }

        $nodes = Node::with(['area', 'devices'])->orderBy('created_at', 'desc')->get();
        $areas = Area::orderBy('name')->get();
        $mqttBrokers = MqttBroker::where('is_active', true)->orderBy('name')->get();

        return view('pages.nodes.index', compact('nodes', 'areas', 'mqttBrokers'));
    }

    public function store(Request $request)
    {

        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'protocol_type' => 'required|in:MQTT,MODBUS_TCP',
            'mqtt_broker_id' => 'nullable|exists:mqtt_brokers,id',
            'mqtt_topic' => 'nullable|required_if:protocol_type,MQTT|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'modbus_ip' => 'nullable|required_if:protocol_type,MODBUS_TCP|string|max:255',
            'modbus_port' => 'nullable|integer',
            'modbus_unit_id' => 'nullable|integer',
            'modbus_polling_interval' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            Node::create($request->only([
                'area_id', 'mqtt_broker_id', 'name', 'protocol_type', 'mqtt_topic', 'filter_key', 'filter_value',
                'modbus_ip', 'modbus_port', 'modbus_unit_id', 'modbus_polling_interval', 'is_active'
            ]));
            DB::commit();
            $this->triggerReload();
            return redirect()->back()->with('success', 'Sensor device created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create Node: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to create sensor device.'])->withInput();
        }
    }

    public function edit(string $id)
    {
        $node = Node::findOrFail($id);
        $areas = Area::orderBy('name')->get();
        $mqttBrokers = MqttBroker::where('is_active', true)->orderBy('name')->get();

        return view('pages.nodes.edit', compact('node', 'areas', 'mqttBrokers'));
    }

    public function show(string $id)
    {
        $node = Node::with([
            'area',
            'devices' => fn($query) => $query->with([
                'latestReading',
                'alarmRule',
                'deviceReadings' => fn($readingQuery) => $readingQuery->latest('received_at')->limit(10),
                'alarmLogs' => fn($logQuery) => $logQuery->latest()->limit(10),
            ])->orderBy('name'),
        ])->findOrFail($id);

        return view('pages.nodes.show', compact('node'));
    }

    public function update(Request $request, string $id)
    {

        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'protocol_type' => 'required|in:MQTT,MODBUS_TCP',
            'mqtt_broker_id' => 'nullable|exists:mqtt_brokers,id',
            'mqtt_topic' => 'nullable|required_if:protocol_type,MQTT|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'modbus_ip' => 'nullable|required_if:protocol_type,MODBUS_TCP|string|max:255',
            'modbus_port' => 'nullable|integer',
            'modbus_unit_id' => 'nullable|integer',
            'modbus_polling_interval' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $node = Node::findOrFail($id);
            $node->update($request->only([
                'area_id', 'mqtt_broker_id', 'name', 'protocol_type', 'mqtt_topic', 'filter_key', 'filter_value',
                'modbus_ip', 'modbus_port', 'modbus_unit_id', 'modbus_polling_interval', 'is_active'
            ]));
            DB::commit();
            $this->triggerReload();
            return redirect()->route('nodes.index')->with('success', 'Sensor device updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update Node: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to update sensor device.'])->withInput();
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $node = Node::findOrFail($id);
            $node->delete();
            DB::commit();
            $this->triggerReload();
            return redirect()->back()->with('success', 'Sensor device deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete sensor device: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to delete sensor device.']);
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
