<?php

namespace App\Http\Controllers;

use App\Models\MqttBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MqttBrokerController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = MqttBroker::withCount('nodes')->orderBy('created_at', 'desc');

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors')
                ->addColumn('name_html', function ($broker) {
                    return '<span class="font-semibold text-slate-900 dark:text-white">' . htmlspecialchars($broker->name) . '</span>';
                })
                ->addColumn('host', function ($broker) {
                    return '<span class="font-mono text-xs text-slate-600 dark:text-slate-300">' . htmlspecialchars($broker->host) . '</span>';
                })
                ->addColumn('port', function ($broker) {
                    return '<span class="font-mono text-xs text-slate-600 dark:text-slate-300">' . htmlspecialchars($broker->port) . '</span>';
                })
                ->addColumn('auth_html', function ($broker) {
                    if ($broker->username) {
                        return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Authenticated
                                </span>';
                    }
                    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                Anonymous
                            </span>';
                })
                ->addColumn('sensors_html', function ($broker) {
                    return '<span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">' . $broker->nodes_count . '</span>';
                })
                ->addColumn('status_html', function ($broker) {
                    if ($broker->is_active) {
                        return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Active
                                </span>';
                    }
                    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                Inactive
                            </span>';
                })
                ->addColumn('action_html', function ($broker) {
                    if (!auth()->user()->can('manage-mqtt-brokers')) {
                        return '';
                    }

                    $editData = htmlspecialchars(json_encode($broker), ENT_QUOTES, 'UTF-8');
                    return '<div class="flex items-center justify-end gap-1">
                                <button @click="editData = ' . $editData . '; editModal = true"
                                    class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Broker">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button @click="brokerId = ' . $broker->id . '; deleteModal = true"
                                    class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Broker">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>';
                })
                ->rawColumns(['name_html', 'host', 'port', 'auth_html', 'sensors_html', 'status_html', 'action_html'])
                ->make(true);
        }

        return view('pages.mqtt-brokers.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            MqttBroker::create($request->only(['name', 'host', 'port', 'username', 'password']));
            DB::commit();
            return redirect()->back()->with('success', 'MQTT Broker created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create MQTT Broker: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to create MQTT Broker.'])->withInput();
        }
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $broker = MqttBroker::findOrFail($id);
            $broker->update($request->only(['name', 'host', 'port', 'username', 'password', 'is_active']));
            DB::commit();
            return redirect()->back()->with('success', 'MQTT Broker updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update MQTT Broker: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to update MQTT Broker.'])->withInput();
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $broker = MqttBroker::findOrFail($id);
            $broker->delete();
            DB::commit();
            return redirect()->back()->with('success', 'MQTT Broker deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete MQTT Broker: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to delete MQTT Broker.'])->withInput();
        }
    }
}
