<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeviceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Device::with('node');
            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('sensor_info', function($device) {
                    $html = '<div class="flex flex-col">
                        <span class="text-sm font-bold text-slate-900 dark:text-white">' . $device->name . '</span>';
                    
                    if($device->node && $device->node->protocol_type === 'MODBUS_TCP') {
                        $html .= '<code class="text-[10px] text-indigo-500 font-mono mt-0.5">Reg: ' . $device->modbus_register_address . ' (' . $device->modbus_register_type . ')</code>
                        <div class="text-[10px] text-slate-500 mt-0.5">Type: ' . $device->modbus_data_type . ' | Scale: ' . $device->modbus_scale . '</div>';
                    } else {
                        $valuePath = $device->value_path ?? 'RAW';
                        $html .= '<code class="text-[10px] text-primary-500 font-mono mt-0.5">' . $valuePath . '</code>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('sensor_device', function($device) {
                    $nodeName = $device->node ? $device->node->name : '—';
                    return '<span class="text-sm text-slate-600 dark:text-slate-300">' . $nodeName . '</span>';
                })
                ->addColumn('unit', function($device) {
                    return '<span class="text-sm font-black text-slate-700 dark:text-slate-200">' . $device->unit . '</span>';
                })
                ->addColumn('action', function($device) {
                    $html = '<div class="flex items-center justify-center space-x-2">';
                    if ($device->node_id) {
                        $nodeShowUrl = route('nodes.show', $device->node_id);
                        $html .= '
                            <a href="'.$nodeShowUrl.'" class="p-2 text-slate-400 hover:text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 rounded-lg transition-all" title="View Parent Sensor Device">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12H9m12 0c-2.485 4-6 6-9 6s-6.515-2-9-6c2.485-4 6-6 9-6s6.515 2 9 6z" /></svg>
                            </a>
                        ';
                    }
                    
                    if (auth()->user() && auth()->user()->can('manage-parameters')) {
                        $editUrl = route('devices.edit', $device->id);
                        $html .= '
                            <a href="'.$editUrl.'" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Sensor">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            </a>
                            <button @click="deleteModal = true; deviceId = '.$device->id.'" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Sensor">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['sensor_info', 'sensor_device', 'unit', 'action'])
                ->make(true);
        }

        // Load node for display
        $devices = Device::with('node')->orderBy('created_at', 'desc')->get();
        // For the dropdown in create/edit modal
        $nodes = Node::orderBy('name')->get();

        return view('pages.devices.index', compact('devices', 'nodes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'node_id'    => 'required|exists:nodes,id',
            'name'       => 'required|string|max:255',
            'value_path' => 'nullable|string|max:255',
            'unit'       => 'nullable|string|max:255',
            'notes'      => 'nullable|string|max:500',
            'value_formula' => 'nullable|string|max:255',
            'display_decimals' => 'nullable|integer|min:0|max:10',
            'modbus_register_address' => 'nullable|integer',
            'modbus_register_type' => 'nullable|in:HOLDING_REGISTER,INPUT_REGISTER',
            'modbus_data_type' => 'nullable|in:INT16,UINT16,FLOAT32',
            'modbus_byte_order' => 'nullable|in:ABCD,DCBA,CDAB,BADC',
            'modbus_scale' => 'nullable|numeric',
            'is_active'  => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            Device::create([
                'node_id'    => $request->input('node_id'),
                'name'       => $request->input('name'),
                'value_path' => $request->input('value_path'),
                'unit'       => $request->input('unit'),
                'notes'      => $request->input('notes'),
                'value_formula' => $request->input('value_formula'),
                'display_decimals' => $request->input('display_decimals'),
                'modbus_register_address' => $request->input('modbus_register_address'),
                'modbus_register_type' => $request->input('modbus_register_type'),
                'modbus_data_type' => $request->input('modbus_data_type'),
                'modbus_byte_order' => $request->input('modbus_byte_order'),
                'modbus_scale' => $request->input('modbus_scale'),
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->back()->with('success', 'Sensor created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create Device: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to create sensor. Please try again.'])->withInput()
                ->with('show_create_modal', true);
        }
    }

    public function edit(string $id)
    {
        $device = Device::findOrFail($id);
        $nodes = Node::orderBy('name')->get();

        return view('pages.devices.edit', compact('device', 'nodes'));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'node_id'    => 'required|exists:nodes,id',
            'name'       => 'required|string|max:255',
            'value_path' => 'nullable|string|max:255',
            'unit'       => 'nullable|string|max:255',
            'notes'      => 'nullable|string|max:500',
            'value_formula' => 'nullable|string|max:255',
            'display_decimals' => 'nullable|integer|min:0|max:10',
            'modbus_register_address' => 'nullable|integer',
            'modbus_register_type' => 'nullable|in:HOLDING_REGISTER,INPUT_REGISTER',
            'modbus_data_type' => 'nullable|in:INT16,UINT16,FLOAT32',
            'modbus_byte_order' => 'nullable|in:ABCD,DCBA,CDAB,BADC',
            'modbus_scale' => 'nullable|numeric',
            'is_active'  => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $device = Device::findOrFail($id);

            $device->update([
                'node_id'    => $request->input('node_id'),
                'name'       => $request->input('name'),
                'value_path' => $request->input('value_path'),
                'unit'       => $request->input('unit'),
                'notes'      => $request->input('notes'),
                'value_formula' => $request->input('value_formula'),
                'display_decimals' => $request->input('display_decimals'),
                'modbus_register_address' => $request->input('modbus_register_address'),
                'modbus_register_type' => $request->input('modbus_register_type'),
                'modbus_data_type' => $request->input('modbus_data_type'),
                'modbus_byte_order' => $request->input('modbus_byte_order'),
                'modbus_scale' => $request->input('modbus_scale'),
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->route('devices.index')->with('success', 'Sensor updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update Device: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update sensor. Please try again.'])
                ->withInput();
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $device = Device::findOrFail($id);
            $device->delete();

            DB::commit();
            $this->triggerReload();

            return redirect()->back()->with('success', 'Sensor deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete sensor: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to delete sensor. Please try again.']);
        }
    }

    /**
     * GET /api/mqtt-subscriptions
     *
     * Returns all unique MQTT topics and their Node+Device mappings.
     * Used by Node.js MQTT Client for dynamic subscription.
     */
    public function mqttSubscriptions()
    {
        $brokers = \App\Models\MqttBroker::where('is_active', true)
            ->with(['nodes' => function($q) {
                $q->where('is_active', true)
                  ->whereNotNull('mqtt_topic')
                  ->with('devices');
            }])
            ->get();

        $formattedBrokers = $brokers->map(function ($broker) {
            $nodes = $broker->nodes;
            $topics = $nodes->pluck('mqtt_topic')->unique()->values();

            return [
                'id' => $broker->id,
                'name' => $broker->name,
                'host' => $broker->host,
                'port' => $broker->port,
                'username' => $broker->username,
                'password' => $broker->password,
                'topics' => $topics,
                'nodes' => $nodes->map(function ($node) {
                    return [
                        'id' => $node->id,
                        'name' => $node->name,
                        'mqtt_topic' => $node->mqtt_topic,
                        'filter_key' => $node->filter_key,
                        'filter_value' => $node->filter_value,
                        'devices' => $node->devices->map(function ($device) {
                            return [
                                'id' => $device->id,
                                'name' => $device->name,
                                'value_path' => $device->value_path,
                                'unit' => $device->unit,
                                'value_formula' => $device->value_formula,
                                'display_decimals' => $device->display_decimals,
                            ];
                        })
                    ];
                })
            ];
        });

        // Ensure backward compatibility: if a driver still expects top-level nodes/topics, 
        // we can provide the first broker's or all nodes flattened (optional).
        // But since we are rewriting the driver, we will just return the array of brokers.
        return response()->json([
            'brokers' => $formattedBrokers,
        ]);
    }

    /**
     * GET /api/modbus-subscriptions
     *
     * Returns all active Modbus TCP nodes and their Device mappings.
     * Used by Node.js Modbus Client for dynamic configuration.
     */
    public function modbusSubscriptions()
    {
        $nodes = Node::with('devices')
            ->where('is_active', true)
            ->where('protocol_type', 'MODBUS_TCP')
            ->whereNotNull('modbus_ip')
            ->orderBy('name')
            ->get([
                'id', 'area_id', 'name',
                'modbus_ip', 'modbus_port', 'modbus_unit_id', 'modbus_polling_interval',
            ]);

        return response()->json([
            'nodes' => $nodes,
        ]);
    }

    /**
     * Helper to trigger hot reload on node.js bridges
     */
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
