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
            'mqtt_topic' => 'required|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            Node::create($request->all());
            DB::commit();
            $this->triggerReload();
            return redirect()->back()->with('success', 'Hardware Node created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Failed to create Node.'])->withInput();
        }
    }

    public function edit(string $id)
    {
        $node = Node::findOrFail($id);
        $areas = Area::orderBy('name')->get();

        return view('pages.nodes.edit', compact('node', 'areas'));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'name' => 'required|string|max:255',
            'mqtt_topic' => 'required|string|max:255',
            'filter_key' => 'nullable|string|max:255',
            'filter_value' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $node = Node::findOrFail($id);
            $node->update($request->all());
            DB::commit();
            $this->triggerReload();
            return redirect()->route('nodes.index')->with('success', 'Hardware Node updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Failed to update Node.'])->withInput();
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
            return redirect()->back()->with('success', 'Node deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Failed to delete Node.']);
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
