<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeviceRequest;
use App\Http\Requests\UpdateDeviceRequest;
use App\Models\Area;
use App\Models\Device;
use App\Services\CctvCaptureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeviceController extends Controller
{
    public function __construct(private readonly CctvCaptureService $cctvCaptureService) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Load node for display
        $devices = Device::with('node')->orderBy('created_at', 'desc')->get();
        // For the dropdown in create/edit modal
        $nodes = \App\Models\Node::orderBy('name')->get();

        return view('pages.devices.index', compact('devices', 'nodes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'node_id'    => 'required|exists:nodes,id',
            'name'       => 'required|string|max:255',
            'value_path' => 'nullable|string|max:255',
            'type'       => 'required|string|max:255',
            'unit'       => 'nullable|string|max:255',
            'is_active'  => 'boolean',
            'cctv_enabled' => 'boolean',
            'cctv_source_type' => 'required_if:cctv_enabled,1|nullable|in:snapshot,vendor_api,rtsp',
            'cctv_capture_url' => 'required_if:cctv_enabled,1|nullable|url|max:2048',
            'cctv_auth_type' => 'nullable|in:none,basic,bearer',
            'cctv_username' => 'nullable|string|max:255',
            'cctv_password_or_token' => 'nullable|string|max:1000',
            'cctv_timeout_seconds' => 'nullable|integer|min:1|max:60',
            'cctv_notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            Device::create([
                'node_id'    => $request->input('node_id'),
                'name'       => $request->input('name'),
                'value_path' => $request->input('value_path'),
                'type'       => $request->input('type'),
                'unit'       => $request->input('unit'),
                'is_active'  => $request->input('is_active', true),
                ...$this->cctvAttributes($request),
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->back()->with('success', 'Sensor created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Failed to create sensor. Please try again.'])->withInput()
                ->with('show_create_modal', true);
        }
    }

    public function edit(string $id)
    {
        $device = Device::findOrFail($id);
        $nodes = \App\Models\Node::orderBy('name')->get();

        return view('pages.devices.edit', compact('device', 'nodes'));
    }

    public function show(string $id)
    {
        $device = Device::with([
            'node',
            'latestReading',
            'alarmRule',
            'latestSuccessfulCapture',
            'captures' => fn($query) => $query->latest('captured_at')->limit(5),
            'deviceReadings' => fn($query) => $query->latest('received_at')->limit(10),
            'alarmLogs' => fn($query) => $query->latest()->limit(10),
        ])->findOrFail($id);

        // The detail page is the trigger point for an immediate fresh CCTV snapshot.
        $captureResult = $this->cctvCaptureService->captureForDevice($device);

        return view('pages.devices.show', [
            'device' => $device->fresh([
                'node',
                'latestReading',
                'alarmRule',
                'latestSuccessfulCapture',
                'captures' => fn($query) => $query->latest('captured_at')->limit(5),
                'deviceReadings' => fn($query) => $query->latest('received_at')->limit(10),
                'alarmLogs' => fn($query) => $query->latest()->limit(10),
            ]),
            'captureResult' => $captureResult,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'node_id'    => 'required|exists:nodes,id',
            'name'       => 'required|string|max:255',
            'value_path' => 'nullable|string|max:255',
            'type'       => 'required|string|max:255',
            'unit'       => 'nullable|string|max:255',
            'is_active'  => 'boolean',
            'cctv_enabled' => 'boolean',
            'cctv_source_type' => 'required_if:cctv_enabled,1|nullable|in:snapshot,vendor_api,rtsp',
            'cctv_capture_url' => 'required_if:cctv_enabled,1|nullable|max:2048',
            'cctv_auth_type' => 'nullable|in:none,basic,bearer',
            'cctv_username' => 'nullable|string|max:255',
            'cctv_password_or_token' => 'nullable|string|max:1000',
            'cctv_timeout_seconds' => 'nullable|integer|min:1|max:60',
            'cctv_notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $device = Device::findOrFail($id);

            $device->update([
                'node_id'    => $request->input('node_id'),
                'name'       => $request->input('name'),
                'value_path' => $request->input('value_path'),
                'type'       => $request->input('type'),
                'unit'       => $request->input('unit'),
                'is_active'  => $request->has('is_active') ? $request->input('is_active') : $device->is_active,
                ...$this->cctvAttributes($request),
            ]);

            DB::commit();
            $this->triggerReload();

            return redirect()->route('devices.index')->with('success', 'Sensor updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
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
        $nodes = \App\Models\Node::with('devices')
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

    private function cctvAttributes(Request $request): array
    {
        if (! config('features.cctv_capture_enabled') || ! $request->boolean('cctv_enabled')) {
            return [
                'cctv_enabled' => false,
                'cctv_source_type' => null,
                'cctv_capture_url' => null,
                'cctv_auth_type' => null,
                'cctv_username' => null,
                'cctv_password_or_token' => null,
                'cctv_timeout_seconds' => 10,
                'cctv_notes' => null,
            ];
        }

        return [
            'cctv_enabled' => true,
            'cctv_source_type' => $request->input('cctv_source_type'),
            'cctv_capture_url' => $request->input('cctv_capture_url'),
            'cctv_auth_type' => $request->input('cctv_auth_type', 'none'),
            'cctv_username' => $request->input('cctv_username'),
            'cctv_password_or_token' => $request->input('cctv_password_or_token'),
            'cctv_timeout_seconds' => $request->input('cctv_timeout_seconds', 10),
            'cctv_notes' => $request->input('cctv_notes'),
        ];
    }
}
