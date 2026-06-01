<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Node;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NodeController extends Controller
{
    public function index()
    {
        $nodes = Node::with(['area', 'devices'])->orderBy('created_at', 'desc')->get();
        $areas = Area::orderBy('name')->get();

        return view('pages.nodes.index', compact('nodes', 'areas'));
    }

    public function store(Request $request)
    {

        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'protocol_type' => 'required|in:MQTT,MODBUS_TCP',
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
                'area_id', 'name', 'protocol_type', 'mqtt_topic', 'filter_key', 'filter_value', 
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

        return view('pages.nodes.edit', compact('node', 'areas'));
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
                'area_id', 'name', 'protocol_type', 'mqtt_topic', 'filter_key', 'filter_value',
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
