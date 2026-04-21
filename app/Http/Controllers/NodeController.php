<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Node;
use App\Services\NodeCctvCaptureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NodeController extends Controller
{
    public function __construct(private readonly NodeCctvCaptureService $nodeCctvCaptureService) {}

    public function index()
    {
        $nodes = Node::with(['area', 'devices'])->orderBy('created_at', 'desc')->get();
        $areas = Area::orderBy('name')->get();

        return view('pages.nodes.index', compact('nodes', 'areas'));
    }

    public function store(Request $request)
    {
        $this->normalizeCoordinateInput($request);

        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'mqtt_topic' => 'required|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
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
            Node::create([
                ...$request->only(['area_id', 'name', 'mqtt_topic', 'filter_key', 'filter_value', 'latitude', 'longitude', 'is_active']),
                ...$this->cctvAttributes($request),
            ]);
            DB::commit();
            $this->triggerReload();
            return redirect()->back()->with('success', 'Sensor device created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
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
            'latestSuccessfulCapture',
            'captures' => fn($query) => $query->latest('captured_at')->limit(5),
            'devices' => fn($query) => $query->with([
                'latestReading',
                'alarmRule',
                'deviceReadings' => fn($readingQuery) => $readingQuery->latest('received_at')->limit(10),
                'alarmLogs' => fn($logQuery) => $logQuery->latest()->limit(10),
            ])->orderBy('name'),
        ])->findOrFail($id);

        $captureResult = $this->nodeCctvCaptureService->captureForNode($node);

        return view('pages.nodes.show', [
            'node' => $node->fresh([
                'area',
                'latestSuccessfulCapture',
                'captures' => fn($query) => $query->latest('captured_at')->limit(5),
                'devices' => fn($query) => $query->with([
                    'latestReading',
                    'alarmRule',
                    'deviceReadings' => fn($readingQuery) => $readingQuery->latest('received_at')->limit(10),
                    'alarmLogs' => fn($logQuery) => $logQuery->latest()->limit(10),
                ])->orderBy('name'),
            ]),
            'captureResult' => $captureResult,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->normalizeCoordinateInput($request);

        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'mqtt_topic' => 'required|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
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
            $node = Node::findOrFail($id);
            $node->update([
                ...$request->only(['area_id', 'name', 'mqtt_topic', 'filter_key', 'filter_value', 'latitude', 'longitude', 'is_active']),
                ...$this->cctvAttributes($request),
            ]);
            DB::commit();
            $this->triggerReload();
            return redirect()->route('nodes.index')->with('success', 'Sensor device updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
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

    private function normalizeCoordinateInput(Request $request): void
    {
        $request->merge([
            'latitude' => $this->normalizeCoordinateValue($request->input('latitude')),
            'longitude' => $this->normalizeCoordinateValue($request->input('longitude')),
        ]);
    }

    private function normalizeCoordinateValue(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            return $value;
        }

        $normalized = trim($value);

        if ($normalized === '') {
            return null;
        }

        return str_replace(',', '.', $normalized);
    }
}
