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
    public function index()
    {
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
            'value_formula' => 'nullable|string|max:255',
            'display_decimals' => 'nullable|integer|min:0|max:10',
            'modbus_register_address' => 'nullable|integer',
            'modbus_register_type' => 'nullable|in:HOLDING_REGISTER,INPUT_REGISTER',
            'modbus_data_type' => 'nullable|in:INT16,FLOAT32',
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
                'value_formula' => $request->input('value_formula'),
                'display_decimals' => $request->input('display_decimals'),
                'modbus_register_address' => $request->input('modbus_register_address'),
                'modbus_register_type' => $request->input('modbus_register_type'),
                'modbus_data_type' => $request->input('modbus_data_type'),
                'modbus_scale' => $request->input('modbus_scale'),
                'is_active'  => $request->input('is_active', true),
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
            'value_formula' => 'nullable|string|max:255',
            'display_decimals' => 'nullable|integer|min:0|max:10',
            'modbus_register_address' => 'nullable|integer',
            'modbus_register_type' => 'nullable|in:HOLDING_REGISTER,INPUT_REGISTER',
            'modbus_data_type' => 'nullable|in:INT16,FLOAT32',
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
                'value_formula' => $request->input('value_formula'),
                'display_decimals' => $request->input('display_decimals'),
                'modbus_register_address' => $request->input('modbus_register_address'),
                'modbus_register_type' => $request->input('modbus_register_type'),
                'modbus_data_type' => $request->input('modbus_data_type'),
                'modbus_scale' => $request->input('modbus_scale'),
                'is_active'  => $request->has('is_active') ? $request->input('is_active') : $device->is_active,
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
        $nodes = Node::with('devices')
            ->where('is_active', true)
            ->whereNotNull('mqtt_topic')
            ->orderBy('mqtt_topic')
            ->get(['id', 'area_id', 'name', 'mqtt_topic', 'filter_key', 'filter_value']);

        $topics = $nodes->pluck('mqtt_topic')->unique()->values();

        return response()->json([
            'topics' => $topics,
            'nodes'  => $nodes,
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
        $nodes = Node::with(['devices' => function ($q) {
                $q->where('is_active', true);
            }])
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
