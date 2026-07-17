<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AreaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Area::query();
            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('name', function($area) {
                    return '<span class="text-sm font-bold text-slate-900 dark:text-white">' . $area->name . '</span>';
                })
                ->addColumn('created_at', function($area) {
                    return '<span class="font-mono text-sm text-slate-500 dark:text-slate-400">' . $area->created_at->format('d/m/Y H:i') . '</span>';
                })
                ->addColumn('action', function($area) {
                    $editUrl = route('areas.edit', $area->id);
                    $html = '
                        <div class="flex items-center justify-center space-x-3">';
                    
                    if (auth()->user() && auth()->user()->can('manage-areas')) {
                        $html .= '
                            <a href="'.$editUrl.'" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Area">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </a>
                            <button @click="deleteModal = true; areaId = '.$area->id.'" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Area">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>';
                    }
                    $html .= '</div>';
                    
                    return $html;
                })
                ->rawColumns(['name', 'created_at', 'action'])
                ->make(true);
        }
        
        return view('pages.areas.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAreaRequest $request)
    {
        DB::beginTransaction();
        try {
            Area::create([
                'name' => $request->input('name'),
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Area created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create area: ' . $e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Failed to create area. Please try again.'])->withInput()
                ->with('show_create_modal', true);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Area $area)
    {
        return view('pages.areas.edit', compact('area'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAreaRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $device = Area::findOrFail($id);

            $device->update([
                'name'      => $request->input('name'),
            ]);

            DB::commit();

            return redirect()->route('areas.index')->with('success', 'Area updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update area: ' . $e->getMessage());

            return redirect()->back()
                ->withErrors(['error' => 'Failed to update area. Please try again.'])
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
            $area = Area::findOrFail($id);

            $area->delete();

            DB::commit();

            return redirect()->back()->with('success', 'Area deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete area: ' . $e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Failed to delete area. Please try again.']);
        }
    }
}
