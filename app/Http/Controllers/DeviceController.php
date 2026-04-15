<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeviceRequest;
use App\Http\Requests\UpdateDeviceRequest;
use App\Models\Area;
use App\Models\Device;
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
        $devices = Device::with('area')->orderBy('created_at', 'desc')->get();
        $areas = Area::orderBy('name')->get();

        return view('pages.devices.index', compact('devices', 'areas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDeviceRequest $request)
    {
        DB::beginTransaction();
        try {
            Device::create([
                'area_id'    => $request->input('area_id'),
                'name'       => $request->input('name'),
                'is_active'  => $request->input('is_active'),
                'mqtt_topic' => $request->input('mqtt_topic'),
                'value_path' => $request->input('value_path'),
                'type'       => $request->input('type'),
                'unit'       => $request->input('unit'),
            ]);

            DB::commit();

            $this->triggerReload();

            return redirect()->back()->with('success', 'Device created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->withErrors(['error' => 'Failed to create device. Please try again.'])->withInput()
                ->with('show_create_modal', true);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $device = Device::findOrFail($id);
        $areas = Area::orderBy('name')->get();

        return view('pages.devices.edit', compact('device', 'areas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDeviceRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $device = Device::findOrFail($id);

            $device->update([
                'area_id'    => $request->input('area_id'),
                'name'       => $request->input('name'),
                'is_active'  => $request->input('is_active'),
                'mqtt_topic' => $request->input('mqtt_topic'),
                'value_path' => $request->input('value_path'),
                'type'       => $request->input('type'),
                'unit'       => $request->input('unit'),
            ]);

            DB::commit();

            $this->triggerReload();

            return redirect()->route('devices.index')->with('success', 'Device updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withErrors(['error' => 'Failed to update device. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $device = Device::findOrFail($id);

            $device->delete();

            DB::commit();

            $this->triggerReload();

            return redirect()->back()->with('success', 'Device deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->withErrors(['error' => 'Failed to delete device. Please try again.']);
        }
    }

    /**
     * GET /api/mqtt-subscriptions
     *
     * Returns all unique MQTT topics and their device mappings.
     * Used by Node.js MQTT Client for dynamic subscription.
     */
    public function mqttSubscriptions()
    {
        $devices = Device::where('is_active', true)
            ->whereNotNull('mqtt_topic')
            ->orderBy('mqtt_topic')
            ->get(['id', 'name', 'mqtt_topic', 'value_path', 'type', 'unit']);

        $topics = $devices->pluck('mqtt_topic')->unique()->values();

        return response()->json([
            'topics'  => $topics,
            'devices' => $devices,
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
